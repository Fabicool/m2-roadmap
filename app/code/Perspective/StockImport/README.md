# Perspective_StockImport — асинхронний імпорт стоку через RabbitMQ

Roadmap 2026, завдання 1.

## Потік

```
POST /V1/test/stock-import ──► ItemsValidator (форма, ліміт 5000, дублікати) ──► 400 з усіма помилками
        │ ок
        ▼
ImportScheduler: bulk_uuid → test_stock_import_bulk(total, batches)
        │ array_chunk по 200
        ▼
publish("test.stock.import", ImportBatch{bulk_uuid, batch_number, items[]}) × N ──► 202 {bulk_uuid, total, batches}

RabbitMQ: exchange "magento" ─(topic test.stock.import)─► queue "test.stock.import"
        ▼
Consumer::process(ImportBatch)
  1. немає bulk → skip (bulk видалено, бо publish впав)
  2. відкинути позиції, які вже є в test_stock_import_log (redelivery)
  3. StockUpdaterInterface::update(items) → помилка/успіх на кожну позицію
  4. INSERT IGNORE результатів у test_stock_import_log

GET /V1/test/stock-import/:bulkUuid ──► {bulk_uuid, status, total, processed, failed, errors[]}
```

`processed` = успішні + невдалі, `failed` — підмножина. `status`: `pending` → `in_progress` → `complete`.

## Ключові рішення

- **Валідація розділена на два рівні.** Синхронно (400) перевіряються тільки форма запиту
  і ліміти. Бізнес-помилки (невідомий SKU, невідомий склад, тип товару без qty, помилка save)
  обробляються по кожній позиції в consumer і пишуться в лог. Так одна погана позиція не
  валить ні запит, ні батч.
- **Батч = повідомлення.** Розбиття на 200 відбувається при публікації, а не в consumer.
  Повідомлення маленькі, кілька consumer-ів можуть працювати паралельно, а redelivery
  повторює тільки один батч.
- **Ідемпотентність.**
  - unique `(bulk_uuid, sku, warehouse_code)` у `test_stock_import_log` і `INSERT IGNORE`
    гарантують, що позиція записується лише раз;
  - перед обробкою consumer відкидає позиції, які вже є в лозі;
  - qty абсолютна (set, не increment), тож навіть падіння між save стоку і записом у лог
    при повторі дасть той самий результат;
  - прогрес рахується з логу (`COUNT ... GROUP BY status`), а не лічильниками, тому подвоїтись
    не може.
- **Батчинг у БД.** SKU → product_id/type_id одним запитом, stock items одним `getList()`
  на батч. Per-item лишається тільки `save()`, щоб помилка була ізольована.
- **202 Accepted.** Webapi завжди віддає 200 для синхронних маршрутів, тому стоїть плагін
  `afterProcess` на `SynchronousRequestProcessor` (тільки область `webapi_rest`).
  Сервісний контракт про HTTP нічого не знає.
- **MSI.** У цьому checkout (magento2 `2.4-develop`) модулів Inventory немає, тому
  `StockUpdaterInterface` реалізований через CatalogInventory (`StockItemRepositoryInterface`),
  а `warehouse_code` приймається тільки `default`. Щоб перейти на MSI, достатньо нової
  реалізації на `SourceItemsSaveInterface` (вона одразу приймає весь батч) і заміни
  preference в `etc/di.xml`.
- **Повідомлення типізоване.** `communication.xml` описує `ImportBatchInterface`, тож
  MessageEncoder серіалізує його через ServiceOutputProcessor і десеріалізує через
  ServiceInputProcessor, як Web API.

## Таблиці

| Таблиця | Що зберігає |
|---|---|
| `test_stock_import_bulk` | `bulk_uuid` (PK), `total`, `batches`, `created_at` |
| `test_stock_import_log` | один рядок на позицію: `status` success/failed, `message`; unique `(bulk_uuid, sku, warehouse_code)`, FK на bulk з CASCADE |

## Запуск

Consumer постійно працює в окремому контейнері `stock-import-consumer` (див. `.warden/warden-env.yml`).
Після зміни коду його треба перезапустити:

```bash
warden env restart stock-import-consumer
```

Вручну:

```bash
warden env exec php-fpm bin/magento queue:consumers:start test.stock.import --single-thread
```

Лог: `var/log/stock_import.log`. Черга: https://rabbitmq.roadmap.test (guest/guest).

## Приклад

```bash
TOKEN=$(curl -sk -X POST https://app.roadmap.test/rest/V1/integration/admin/token \
  -H 'Content-Type: application/json' -d '{"username":"admin","password":"..."}' | tr -d '"')

curl -sk -X POST https://app.roadmap.test/rest/V1/test/stock-import \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"items":[{"sku":"product_dynamic_1","qty":42,"warehouse_code":"default"},
                {"sku":"nope","qty":1,"warehouse_code":"default"}]}'
# 202 {"bulk_uuid":"25ef…","total":2,"batches":1}

curl -sk https://app.roadmap.test/rest/V1/test/stock-import/25ef… -H "Authorization: Bearer $TOKEN"
# {"status":"complete","total":2,"processed":2,"failed":1,
#  "errors":[{"sku":"nope","warehouse_code":"default","message":"Product with SKU \"nope\" does not exist."}]}
```

Тіло запиту має обгортку `{"items": [...]}`, бо Magento REST мапить JSON на іменовані параметри
методу сервісу. ACL: `Perspective_StockImport::import`.

## Перевірено (2026-12-07)

| Сценарій | Результат |
|---|---|
| 1003 позиції (1000 валідних + невідомий SKU + склад `kyiv` + configurable) | 202, 6 батчів, `complete`, failed 3 з причинами |
| 5000 позицій | 202, 25 батчів, усі 5000 оброблено |
| 5001 позиція, порожній запит, від'ємна qty, дубль SKU+склад (без урахування регістру) | 400 з усіма помилками |
| Невідомий `bulk_uuid` | 404 |
| Без токена | 401 |
| Повторна публікація вже обробленого батча | `skipped (redelivery)`, лічильники й qty не змінились |

## Тести

```bash
warden env exec php-fpm vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/Perspective/StockImport/Test/Unit
```

## Що можна додати

- Реалізація для MSI (`SourceItemsSaveInterface`) і перевірка `warehouse_code` через `SourceRepository`.
- Dead-letter queue: зараз при інфраструктурній помилці (БД недоступна) Magento робить
  `reject(requeue=false)` і батч губиться, а bulk лишається `in_progress`. Повторний POST безпечний.
- Порядок між різними bulk не гарантований: якщо той самий SKU прийде у двох запитах,
  переможе той батч, який оброблено останнім.
