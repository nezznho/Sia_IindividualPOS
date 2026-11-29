# GreenCart POS — Integration Guide

Owner: **Zen** · System: **POS**
Web: <http://54.252.38.189> · API base: `http://54.252.38.189/api/v1`

This file is the contract for the other four systems (CRM, Payment, Inventory, Marketing):
what the POS **provides**, and which partner endpoints the POS **calls**, and when.

---

## 1. POS API (what partners can read)

- **Read-only.** Every endpoint is `GET`. JSON only.
- **Auth:** header `X-API-KEY: <your key>`. `Authorization: Bearer <key>` and `?api_key=<key>` also work; prefer the header.
- **One key per partner.** Zen gives each owner their own key privately. Keys are stored hashed and can be revoked one by one:

  | Key name    | Given to |
  |-------------|----------|
  | `crm`       | Mark (CRM) |
  | `payment`   | Mater (Payment) |
  | `inventory` | Kleyr (Inventory) |
  | `marketing` | Malabha (Marketing) |

- **Rate limit:** 60 requests/minute.
- **Errors are always JSON:**
  `401 {"message":"Invalid or missing API key. ..."}` · `404 {"message":"..."}` · `422 {"message":"...","errors":{field:[...]}}`
- **Money** is in currency units (`150.5`), not cents. **Dates** are `YYYY-MM-DD`; `updated_at` is ISO-8601.
- **Pagination** (lists marked *paginated*): Laravel's default format at the top level, no `meta` wrapper:
  `{"current_page":1,"data":[...],"last_page":1,"per_page":20,"total":3,"next_page_url":null,...}`.
  `?per_page=` 1–100 (default 20), `?page=`.

| Method | Path | Query parameters | Returns |
|---|---|---|---|
| GET | `/health` | — (**public, no key**) | `{"status":"ok","time":"..."}` |
| GET | `/summary` | `date` (default today) | date, sales_count, total_sales, total_paid, total_due, products_count, low_stock_count, customers_count, **currency, by_payment_status, by_payment_method, returns_count, returns_total, quotations_count, low_stock_products[]** |
| GET | `/products` | `search` (name/code, partial), **`code` (exact)**, `category_id`, **`low_stock=1`**, `per_page`, `page` | paginated products |
| GET | `/products/{id}` | — | one product |
| GET | `/categories` | — | id, code, name, products_count (not paginated) |
| GET | `/customers` | `search` (name/phone/**email**, partial), **`email` (exact)**, `per_page`, `page` | paginated customers |
| GET | `/customers/{id}` | — | one customer |
| GET | `/sales` | `from`, `to` (dates), `payment_status` (`Paid`/`Partial`/`Unpaid`), **`customer_id`**, **`reference` (exact)**, **`updated_since` (datetime)**, `per_page`, `page` | paginated sales, newest first |
| GET | `/sales/{id}` | — | sale + tax/discount/shipping, note, items, payments |

**Bold** = added for the integration. Existing fields and parameters are unchanged.

### Objects

**Product:** `id, name, code, category{id,name}, price, cost, unit, stock, stock_alert, low_stock, image_url`

**Customer:** `id, name, email, phone, city, country, address`

**Sale (list item):**
```json
{
  "id": 12, "reference": "SL-00012", "date": "2026-11-26",
  "customer": {"id": 1, "name": "Juan Dela Cruz"},
  "total_amount": 150, "paid_amount": 150, "due_amount": 0,
  "status": "Completed", "payment_status": "Paid", "payment_method": "Cash",
  "external_payment_id": "42",
  "payment_sync_status": "synced",
  "updated_at": "2026-11-26T14:03:11+08:00"
}
```
New fields: `external_payment_id` = id of the record in the Payment system (null until synced);
`payment_sync_status` = `pending` | `synced` | `failed` | null (sale created before the integration).

**Sale (detail)** adds: `tax_percentage, tax_amount, discount_percentage, discount_amount, shipping_amount, note,
items[{product_id, name, code, quantity, unit_price, sub_total}], payments[{date, amount, method}]`.

**Value lists** — `payment_status`: `Paid` | `Partial` | `Unpaid`.
`payment_method`: `Cash` | `GCash` | `E-Wallet` | `Card` | `Bank Transfer` | `Other`
(sales recorded before this list may still show `Credit Card` or `Cheque`).
All money is in Philippine Peso (PHP, ₱).

**Summary** (`GET /summary?date=2026-11-29`) — the same numbers as the POS dashboard:
```json
{
  "date": "2026-11-29", "sales_count": 4, "total_sales": 4329, "total_paid": 3197, "total_due": 1132,
  "products_count": 18, "low_stock_count": 5, "customers_count": 7,
  "currency": "PHP",
  "by_payment_status": {"Paid": {"count": 3, "total": 1197}, "Partial": {"count": 1, "total": 3132}, "Unpaid": {"count": 0, "total": 0}},
  "by_payment_method": {"Card": {"count": 1, "total": 613, "paid": 613}, "...": {}},
  "returns_count": 0, "returns_total": 0, "quotations_count": 0,
  "low_stock_products": [{"id": 6, "name": "Jasmine Rice 50kg", "code": "RICE-002", "stock": 3, "stock_alert": 4, "unit": "SACK"}]
}
```

### Example requests
```bash
KEY=<your POS key>
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/sales?customer_id=1"
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/sales?reference=SL-00012"
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/sales?updated_since=2026-11-26T00:00:00"
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/customers?email=juan@example.com"
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/products?code=P-COKE"
curl -H "X-API-KEY: $KEY" "http://54.252.38.189/api/v1/products?low_stock=1"
```

---

## 2. What the POS calls on partner systems

All calls are **server-side only** (never from the browser). Every call sends `Accept: application/json`
(and `Content-Type: application/json` with a body), uses a 10 s timeout, retries up to 2 times on timeouts/5xx,
and is logged in the POS table `integration_logs` (keys are never logged).
**A partner being down never blocks a cashier:** the sale/customer is saved first, the call runs afterwards
in a queued job, and anything not accepted is retried every 10 minutes.

### Payment (Mater) — `X-API-Key`
| When | Call | Body |
|---|---|---|
| A sale is saved (POS screen or Sales › Create) | `GET /payments?order_reference=SL-xxxxx`, then `POST /payments` if none exists | see below |
| A sale changes (payment added on Partial/Unpaid, sale edited) | `PATCH /payments/{external_payment_id}` | same fields |
| A sale is deleted | `PATCH /payments/{id}` | `{"status":"failed","reference_number":"POS-SALE-12 VOID: sale deleted in POS"}` (the record is kept) |
| Every 10 min | retry of sales with status pending/failed | |

```json
{
  "order_reference": "SL-00012",
  "amount": 150.00,
  "payment_method": "Cash",
  "status": "paid",
  "reference_number": "POS-SALE-12",
  "source": "pos",
  "customer_name": "Juan Dela Cruz",
  "customer_email": "juan@example.com",
  "description": "GreenCart POS sale SL-00012"
}
```
- `status` = `paid` when the POS payment status is `Paid`, otherwise `pending`; `failed` for a deleted sale.
- `amount` is the sale **total**.
- **No duplicates:** `order_reference` = the POS sale reference. Before creating, the POS looks for an existing payment
  with that reference (exact match, so it works with or without the `?order_reference=` filter), and stores the returned `id`.
  A `duplicate:true` answer is accepted the same way.
- Needs from Mater: `GET /health` (public) and accepting the extra fields `source, customer_name, customer_email, description`.

### CRM (Mark) — `Authorization: Bearer <token>`
| When | Call |
|---|---|
| A customer is created or edited in POS | `PUT /contacts/{crm_contact_id}` if known; else `GET /contacts?email=…&search=…` and `PUT` the exact email match; else `POST /contacts` |
| Every 10 min | retry of customers with status pending/failed |
| Once, manually | `php artisan integration:push-customers` (all existing customers) |

```json
{
  "first_name": "Juan Dela", "last_name": "Cruz",
  "email": "juan@example.com", "phone": "0917...",
  "notes": "City: Cebu / Country: PH / Address: 1 Main St (from GreenCart POS)",
  "external_source": "pos", "external_id": "1",
  "tags": [7]
}
```
- Name split at the **last space**; `last_name` = `-` when there is only one word.
- `tags` is sent only if `CRM_POS_CUSTOMER_TAG_ID` is set (the id of the "POS Customer" tag in the CRM — Mark to provide).
- Health check: `GET http://15.134.236.34/up`.
- Needs from Mark: a token for the POS, the "POS Customer" tag id, and (once live) the upsert on `external_source`+`external_id`.

### Inventory (Kleyr) — header from `INVENTORY_API_KEY_HEADER` (default `X-API-KEY`), sent only if a key is set
| When | Call | Used for |
|---|---|---|
| Product list / product page (cached 10 min) | `GET /items` | "Warehouse" column and "Warehouse Stock" row, matched by product **code**, then by **name** |
| Products › Warehouse Low Stock (cached 10 min) | `GET /items` and `GET /items/stock-limit` | POS low-stock products with their warehouse quantity |

- Answers are read as `{"status","message","data":[...]}`; a `404 "... not found"` is treated as an empty list.
- Until Kleyr publishes the item fields, these names are accepted: code `code|item_code|sku|product_code|barcode`,
  name `name|item_name|product_name|title`, quantity `quantity|stock|qty|current_stock|stock_quantity|quantity_on_hand|available_quantity`.
- Needs from Kleyr: the auth decision, the item field names, and `GET /health`.

### Marketing (Malabha) — `x-api-key`, sent only if a key is set
| When | Call | Used for |
|---|---|---|
| POS screen (cached 10 min) | `GET /campaigns?status=active` | "Active promotions" box for cashiers: `status = active` and today between `start_date` and `end_date` (filtered by the POS as well) |

- Health check: `GET /health`.

---

## 3. POS configuration (.env on the server)

Values are set only in the server's `.env` (never committed). `.env.example` lists the names with empty values.

| Variable | Meaning |
|---|---|
| `PAYMENT_API_BASE_URL` | `http://54.167.123.249/api` |
| `PAYMENT_API_KEY` | key from Mater |
| `CRM_API_BASE_URL` | `http://15.134.236.34/api/v1` |
| `CRM_API_TOKEN` | token from Mark |
| `CRM_POS_CUSTOMER_TAG_ID` | optional: id of the CRM tag "POS Customer" |
| `INVENTORY_API_BASE_URL` | `http://15.135.255.11:8080/api` |
| `INVENTORY_API_KEY` / `INVENTORY_API_KEY_HEADER` | key from Kleyr / header name (default `X-API-KEY`) |
| `MARKETING_API_BASE_URL` | `http://3.107.41.153:3000/api` |
| `MARKETING_API_KEY` | key from Malabha (optional while `/campaigns` is public) |
| `INTEGRATION_TIMEOUT` | seconds for background calls (default 10) |
| `INTEGRATION_UI_TIMEOUT` | seconds for calls made while a page renders (default 3) |
| `INTEGRATION_PUSH_PAYMENTS` | `true`/`false` |
| `INTEGRATION_PUSH_CUSTOMERS_TO_CRM` | `true`/`false` |
| `QUEUE_CONNECTION` | `database` in production (a `queue` container runs the jobs) |

Optional overrides: `PAYMENT_HEALTH_URL`, `CRM_HEALTH_URL`, `INVENTORY_HEALTH_URL`, `MARKETING_HEALTH_URL`.

## 4. Operations

- **Settings › Integrations** (admin only): base URL, configured yes/no, live health, last successful call,
  last 20 calls per system, **Test connection** and **Sync now** buttons.
- **Sale detail page:** badge `Payment: synced / pending / failed`.
- Commands:
  ```bash
  php artisan integration:retry-payments                    # pending/failed sales (also runs every 10 min)
  php artisan integration:retry-payments --include-unsynced # also sales created before the integration
  php artisan integration:push-customers                    # all customers to the CRM (safe to repeat)
  php artisan api-key generate "name" | list | revoke <id>  # inbound POS API keys
  ```
- Containers (`docker-compose.prod.yml`): `app` (web), `queue` (runs integration jobs), `scheduler` (every-10-minute retries), `db`.

## 5. Known differences / limits
- POS-only mode hides Sales › Create, Sale Returns and Purchases. Sales are created on the POS screen; the Sales › Create
  path is still covered (same model events) if it is re-enabled.
- Sale returns are not linked to a sale in this codebase, so "fully returned" cannot be detected; a **deleted** sale marks its payment `failed`.
- Deleting a single payment row under a sale does not change the sale's totals in the original code, so it is not sent.
