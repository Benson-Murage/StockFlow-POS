# Architecture Guide

## Backend

- Laravel 11 with route/service/model architecture.
- Controllers delegate to services: `CheckoutService`, `InventoryService`, `PaymentService`, `ReceiptService`, `ReturnService`, `SaleService`, `InventoryCostService`.
- Repositories encapsulate query logic: `SaleRepository`, `ProductRepository`, `PurchaseRepository`, `ContactRepository`, `InventoryRepository`, `UserRepository`.
- Business logic lives in `app/Services`. Controllers orchestrate.
- Middleware in `app/Http/Middleware`.
- Validation in FormRequests under `app/Http/Requests`.

## Frontend

- React 19 with Inertia v2.
- MUI v7 components.
- Context providers in `resources/js/Context`.
- Pages under `resources/js/Pages`.

## Database

- Migrations in `database/migrations`.
- Indexes in `2026_07_29_000001_*`.
- Soft deletes for audit history.

## Secure Defaults

- SecurityHeadersMiddleware and SanitizeInputMiddleware registered globally for web.
- API rate limiting via `RateLimitMiddleware`.
- Optional 2FA middleware for super-admin role.
