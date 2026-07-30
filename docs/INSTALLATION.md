# Installation Guide

## Server Requirements

- PHP 8.2.x with extensions: bcmath, ctype, fileinfo, json, mbstring, openssl, pdo_mysql, tokenizer, xml, curl, gd
- MySQL 8.0+ or MariaDB 10.5+
- Node.js 18+
- Composer

## Installation Steps

1. Clone repository.
2. Copy `.env.example` to `.env` and configure database and mail settings.
3. Run `composer install --no-dev --optimize-autoloader` for production.
4. Run `npm ci && npm run build`.
5. Run `php artisan key:generate --force`.
6. Run `php artisan migrate --force --seed`.
7. Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
8. Point web root to `public/`.

## Permissions

```bash
chmod -R 755 storage bootstrap/cache
```

## Cron / Queue

```bash
* * * * * php /path/to/artisan schedule:run --no-interaction
```

Queue driver defaults to `sync` for small deployments. Use `database` or `redis` for production.
