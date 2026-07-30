# StockFlow-POS

Enterprise-grade Point of Sale built with Laravel 11, React 19, Inertia v2, and MUI v7.

## Requirements

- PHP 8.2+
- Node.js 18+
- MySQL 8.0+ / MariaDB
- Composer

## Installation

```bash
git clone <repository-url>
cd StockFlow-POS
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
npm run build
```

## Testing

```bash
composer test
php artisan test
```

## Architecture

See `docs/ARCHITECTURE.md`.
