# GreenCart POS

Point-of-sale subsystem of the GreenCart grocery system (SIA project). Laravel 10, PHP 8.3, MySQL 8,
Livewire 3, modular (`Modules/`). Currency: Philippine Peso (₱).

**Live:** <http://54.252.38.189> · **API:** `http://54.252.38.189/api/v1` (see [INTEGRATION.md](INTEGRATION.md))

## Scope (AS-IS processes covered by the POS)

| Process | In the POS |
|---|---|
| 3 & 7 Inventory receiving, stock monitoring, replenishment | Products & categories, **Purchases / Receiving**, **Stock Adjustments**, low-stock alerts (`stock <= alert`), Warehouse Low Stock view (Inventory system, optional) |
| 4 & 5 Sales transaction & payment recording | **POS Checkout**, Sales (Paid / Partial / Unpaid), payment methods Cash, GCash, E-Wallet, Card, Bank Transfer; receipts/invoices (PDF); payments synced to the Payment system |
| 6 & 8 Bulk orders, customer lookup, returns | **Quotations** (bulk orders → convert to sale), **Customers** (synced to CRM), **Sale Returns** |
| 9 Sales reporting | **Dashboard / Daily Summary**, Sales, Sales Return and Purchases reports, `GET /api/v1/summary` |

Not part of the POS (handled by other subsystems or out of scope): expenses, purchase returns,
profit & loss and payments reports. They are disabled (`modules_statuses.json`) and blocked (`App\Http\Middleware\PosOnly`).

## Run locally

```bash
composer install
cp .env.example .env          # set DB_* for your MySQL
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan db:seed --class="Database\Seeders\PresentationDemoSeeder"   # optional demo data (₱)
php artisan serve
```

Login: `super.admin@test.com` / `12345678` (change it on any shared server).
Front-end assets are prebuilt in `public/build`; run `npm install && npm run build` only after changing CSS/JS.

## Deploy

Docker on AWS EC2 — see [DEPLOY.md](DEPLOY.md). Demo data for presentations — see [DEMO_DATA.md](DEMO_DATA.md).

## License

[Creative Commons Attribution 4.0 (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/).
Based on the open-source Triangle POS project by Fahim Anzam Dip (CC BY 4.0); modified for GreenCart.
This attribution is required by the license.
