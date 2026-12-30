# E-Commerce Order Management API

A Laravel 10 REST API for products, stock and orders. It reserves stock when an order is placed, deducts it when the order is processed, and restores it when the order is cancelled.

Built as a take-home assignment for a senior Laravel role.

**Stack:** PHP 8.1+, Laravel 10, MySQL, JWT, PHPUnit, GitHub Actions

## Features

- **Catalog:** products with colour/size variants, a unique SKU per variant, search, and CSV import
- **Stock:** quantity and reserved quantity per variant, changed under a row lock so parallel orders cannot oversell
- **Orders:** `pending → processing → shipped → delivered`; cancelling is possible until an order is shipped
- **Access:** JWT login with refresh tokens. Customers see only their own orders; public sign-up always creates a customer
- **Queue jobs:** order status emails

## Structure

```text
app/Modules/
├── Identity/   users, roles, JWT login
├── Catalog/    products, variants, stock
├── Sales/      orders, status workflow, emails
└── Shared/     business rule errors (HTTP 409)
```

Controllers validate the request, `Actions` hold one use case each, and `InventoryService` is the only place that changes stock.

### How stock moves

| Change | `quantity` | `reserved_quantity` |
|---|---|---|
| Order placed | – | + ordered |
| `pending → processing` | − ordered | − ordered |
| `pending → cancelled` | – | − ordered |
| `processing → cancelled` | + ordered | – |

## Run it

You need PHP 8.1+, Composer and MySQL.

```bash
composer install
cp .env.example .env        # set the DB_* values, and JWT_SECRET (openssl rand -hex 32)
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The seeder adds `admin@example.com`, `manager@example.com` and `customer@example.com`, all with the password `password`. They are for local use only.

## API

All paths start with `/api/v1`. Send `Authorization: Bearer <access_token>` unless noted.

| Method | Path | Who |
|---|---|---|
| `POST` | `/auth/register`, `/auth/login`, `/auth/refresh` | Anyone, no token |
| `POST` | `/auth/logout` | Signed in |
| `GET` | `/products/search` | Anyone, no token |
| `GET` `POST` `PUT` `DELETE` | `/products`, `/products/{id}` | Admin, vendor |
| `POST` | `/products/{id}/toggle`, `/products/import/csv` | Admin, vendor |
| `GET` `POST` | `/orders`, `/orders/{id}` | Signed in (customers: own orders) |
| `POST` | `/orders/{id}/status` | Admin, vendor |

Example order:

```bash
curl -X POST http://localhost:8000/api/v1/orders \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"items":[{"product_id":1,"product_variant_id":1,"quantity":2}]}'
```

## Tests

```bash
vendor/bin/phpunit
```

18 feature tests run on in-memory SQLite, so no database setup is needed. SQLite ignores row locks, so parallel orders are not covered by a test.

## Not finished

- The `vendor` role is not seeded, and vendors are not limited to their own products.
- `SendLowStockAlertJob` is queued but does not send anything yet.
- `GenerateInvoicePdfJob` exists but is not connected to an event.
