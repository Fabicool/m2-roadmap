# Roadmap 2026 (Magento 2)

Working project for the roadmap tasks: a Magento Open Source checkout (`magento/magento2`,
`2.4-develop`) with our code on top:

- `app/code/Perspective/*` — task modules (StockImport, PromoEngine)
- `.warden/`, `.env` — Warden environment (`roadmap`, https://app.roadmap.test)
- `roadmap/` — theory notes, benchmarks

## Git

One regular repository, branch `main`:

| Remote | Repo | Use |
|---|---|---|
| `origin` | `git@github.com:Fabicool/m2-roadmap.git` (private) | push our work |
| `upstream` | `https://github.com/magento/magento2.git` | Magento updates |

Update Magento:

```bash
git fetch upstream
git merge upstream/2.4-develop
warden env exec php-fpm composer install
warden env exec php-fpm bin/magento setup:upgrade
```

Not committed: `auth.json` (Magento repo keys) and `.warden/m2config/admin.credentials`.

## Environment

```bash
warden env up
warden env exec php-fpm bin/magento ...
```

Stack: PHP 8.4, MariaDB 11.4, OpenSearch 2.19, RabbitMQ 4.1, Valkey 8.1.
