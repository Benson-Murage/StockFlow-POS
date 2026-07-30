# Deployment Guide

## Build

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

## Environment

Do not commit `.env`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and database credentials.

## Storage

Create storage symlink:

```bash
php artisan storage:link
```

## Database

Use managed database when possible. Run backups daily via scheduled command.

## Monitoring

Use `/health` and `/api/v1/health` endpoints.

## Rollback

Keep the previous release directory. Rebuild from the previous tag if needed.
