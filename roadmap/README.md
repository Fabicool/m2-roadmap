# Roadmap 2026 (Magento 2)

Working repo for the roadmap tasks. It lives on top of a Magento core checkout
(`magento2`, branch `2.4-develop`) and tracks only:

- `app/code/Perspective/*` — task modules (StockImport, PromoEngine)
- `.warden/`, `.env` — Warden environment (`roadmap`, https://app.roadmap.test)
- `roadmap/` — theory notes, benchmarks

## Git

The git dir sits next to the checkout, the work tree is the checkout itself:

```bash
alias rgit='git --git-dir=$HOME/Projects/web/magento/m2-roadmap.git'
rgit status
```

Plain `git` in `magento2/` is still the Magento core fork (contributions);
these paths are excluded there via `.git/info/exclude`.

## Environment

```bash
warden env up
warden env exec php-fpm bin/magento ...
```

Stack: PHP 8.4, MariaDB 11.4, OpenSearch 2.19, RabbitMQ 4.1, Valkey 8.1.
Admin credentials: `.warden/m2config/admin.credentials` (not committed).
