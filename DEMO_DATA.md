# GreenCart POS — Presentation & Documentation Data Cheat Sheet

Loaded by `Database\Seeders\PresentationDemoSeeder` (safe to run again; it never deletes data).
All amounts in Philippine Peso (₱). "Today" = the day the seeder was last run — re-run it on the
morning of the defense so the dashboard and `/api/v1/summary` show today's figures.

```bash
# Docker (server)
sudo docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class="Database\Seeders\PresentationDemoSeeder" --force
# Local
php artisan db:seed --class="Database\Seeders\PresentationDemoSeeder"
```

Sale references are assigned in order (`SL-00001` … `SL-00010` on a database with no earlier sales).
Each demo record has a marker in its note, e.g. `[DEMO-S03]`.

## Daily summary (what the dashboard and `GET /api/v1/summary` show)

| Day | Sales | Total sales | Paid | Due |
|---|---|---|---|---|
| **Today** | **4** | **₱4,329.00** | **₱3,197.00** | **₱1,132.00** |
| Yesterday | 2 | ₱3,512.00 | ₱588.00 | ₱2,924.00 |
| 2 days ago | 1 | ₱309.00 | ₱309.00 | ₱0.00 |
| 3 days ago | 1 | ₱3,314.00 | ₱3,314.00 | ₱0.00 |
| 5 days ago | 1 | ₱676.00 | ₱400.00 | ₱276.00 |
| 6 days ago | 1 | ₱303.00 | ₱303.00 | ₱0.00 |
| **Last 7 days** | **10** | **₱12,443.00** | **₱8,111.00** | **₱4,332.00** |

Today by method: Cash ₱322 · GCash ₱262 · Bank Transfer ₱3,132 (paid ₱2,000) · Card ₱613.
Low-stock items: **5** · Customers: 7 · Demo products: 18.

## Sales

| Marker | Day | Customer | Method | Status | Items | Total | Paid | Due |
|---|---|---|---|---|---|---|---|---|
| S01 | today | Maria Santos | Cash | Paid | 2× Coca-Cola 1.5L, 3× Century Tuna, 1× SkyFlakes | ₱322.00 | ₱322.00 | — |
| S02 | today | Walk-in Customer | GCash | Paid | 4× C2 Green Tea, 2× Piattos, 5× Pancit Canton 60g | ₱262.00 | ₱262.00 | — |
| S03 | today | Calapan Bayside Eatery | Bank Transfer | **Partial** | 2× Sinandomeng 25kg, 12× Alaska Evap | ₱3,132.00 | ₱2,000.00 | ₱1,132.00 |
| S04 | today | Jose Reyes | Card | Paid | 2× Bear Brand 320g, 1× Surf 1kg, 3× Safeguard | ₱613.00 | ₱613.00 | — |
| S05 | −1 | Ramon dela Cruz (RDC Sari-Sari Store) | Cash | **Unpaid** | 2× Pancit Canton Box of 72, 24× Ligo Sardines | ₱2,924.00 | ₱0.00 | ₱2,924.00 |
| S06 | −1 | Ana Villanueva | GCash | Paid | 1× Dinorado 5kg, 4× Argentina Corned Beef | ₱588.00 | ₱588.00 | — |
| S07 | −2 | Walk-in Customer | Cash | Paid | 6× Absolute Water 1L, 1× Nescafe 200g | ₱309.00 | ₱309.00 | — |
| S08 | −3 | Calapan Bayside Eatery | Bank Transfer | Paid | 1× Jasmine Rice 50kg, 24× Alaska Evap | ₱3,314.00 | ₱3,314.00 | — |
| S09 | −5 | Liza Mendoza | Card | **Partial** | 1× Bear Brand, 2× Nescafe, 2× SkyFlakes | ₱676.00 | ₱400.00 | ₱276.00 |
| S10 | −6 | Maria Santos | GCash | Paid | 6× Century Tuna, 1× Coca-Cola 1.5L | ₱303.00 | ₱303.00 | — |

## Other transactions

| Type | Marker | Day | Party | Details | Amount |
|---|---|---|---|---|---|
| Quotation (bulk order) | Q01 | −1 | Calapan Bayside Eatery | 10× Sinandomeng 25kg, 48× Century Tuna, 48× Alaska Evap — status Pending (convert with "Make Sale") | ₱17,052.00 |
| Sale return | R01 | −1 | Ana Villanueva | 1× Argentina Corned Beef (dented), refunded via GCash | ₱62.00 |
| Purchase / receiving | P01 | −4 | Mindoro Rice Traders | 10× Sinandomeng 25kg @ ₱1,150, 15× Dinorado 5kg @ ₱290 — Completed, paid by Bank Transfer | ₱15,850.00 |
| Stock adjustment | A01 | −2 | — | −2 Absolute Water 1L (damaged), −1 Safeguard (missing) | — |

## Products (code · name · unit · price · cost · stock · alert)

| Code | Product | Unit | Price | Cost | Stock | Alert |
|---|---|---|---|---|---|---|
| BEV-001 | Coca-Cola 1.5L | BOTTLE | ₱75.00 | ₱62.00 | 45 | 12 |
| BEV-002 | C2 Green Tea Apple 500ml | BOTTLE | ₱25.00 | ₱19.00 | 56 | 15 |
| BEV-003 | Nescafe Classic 200g | PACK | ₱189.00 | ₱160.00 | **5** | 8 ⚠ |
| BEV-004 | Absolute Distilled Water 1L | BOTTLE | ₱20.00 | ₱15.00 | 114 | 24 |
| RICE-001 | Sinandomeng Rice 25kg | SACK | ₱1,350.00 | ₱1,150.00 | 12 | 5 |
| RICE-002 | Jasmine Rice 50kg | SACK | ₱2,450.00 | ₱2,150.00 | **3** | 4 ⚠ |
| RICE-003 | Dinorado Rice 5kg | PACK | ₱340.00 | ₱290.00 | 21 | 6 |
| CAN-001 | Century Tuna Flakes in Oil 155g | PC | ₱38.00 | ₱32.00 | 81 | 24 |
| CAN-002 | Argentina Corned Beef 260g | PC | ₱62.00 | ₱52.00 | **9** | 12 ⚠ |
| CAN-003 | Ligo Sardines in Tomato Sauce 155g | PC | ₱26.00 | ₱21.00 | 126 | 30 |
| SNK-001 | SkyFlakes Crackers 10 x 25g | PACK | ₱58.00 | ₱48.00 | 37 | 10 |
| SNK-002 | Piattos Cheese 85g | PC | ₱36.00 | ₱30.00 | 53 | 12 |
| SNK-003 | Lucky Me! Pancit Canton 60g | PC | ₱18.00 | ₱14.00 | 95 | 24 |
| SNK-004 | Lucky Me! Pancit Canton (Box of 72) | BOX | ₱1,150.00 | ₱980.00 | **2** | 3 ⚠ |
| DHH-001 | Alaska Evaporated Milk 370ml | PC | ₱36.00 | ₱30.00 | 34 | 20 |
| DHH-002 | Bear Brand Powdered Milk 320g | PACK | ₱182.00 | ₱155.00 | 15 | 6 |
| DHH-003 | Surf Powder Detergent 1kg | PACK | ₱105.00 | ₱88.00 | 24 | 8 |
| DHH-004 | Safeguard Bar Soap 135g | PC | ₱48.00 | ₱40.00 | **4** | 10 ⚠ |

⚠ = low stock (`stock <= stock_alert`) — shown in red on the product list, on the dashboard and in `GET /api/v1/products?low_stock=1`.
Stock is set only when a product is first created; later runs never overwrite it.

## Customers

| Name | Email | Mobile | City (Oriental Mindoro) |
|---|---|---|---|
| Walk-in Customer | walkin@greencart.ph | 09170000000 | Calapan City |
| Maria Santos | maria.santos@gmail.com | 09171234567 | Calapan City |
| Jose Reyes | jose.reyes@yahoo.com | 09281234567 | Naujan |
| Ana Villanueva | ana.villanueva@gmail.com | 09175550123 | Pinamalayan |
| Liza Mendoza | liza.mendoza@gmail.com | 09281112233 | Roxas |
| Ramon dela Cruz (RDC Sari-Sari Store) | rdc.sarisari@gmail.com | 09289876543 | Victoria |
| Calapan Bayside Eatery | bayside.eatery@gmail.com | 09175678901 | Calapan City |

Suppliers: Mindoro Rice Traders (Calapan City), Luzon Consumer Goods Distributor (Batangas City).
All people above are fictional demo data.

## Demo script (works with the Inventory system offline)
1. **Dashboard** (`/home`): today's 4 sales, ₱4,329.00 total, ₱1,132.00 due, 5 low-stock alerts.
2. **POS Checkout**: sell 1× Coca-Cola to Maria (GCash) → total sales becomes ₱4,404.00.
3. **Sales › SL-00003** (Partial) → Add Payment ₱1,132.00 → status Paid.
4. **Quotations › QT-00001** → Make Sale (bulk order).
5. **Sale Returns**, **Purchases / Receiving** and **Stock Adjustments** each show one demo record.
6. API: `curl -H "X-API-KEY: <key>" http://54.252.38.189/api/v1/summary`.

Demo sales are **not** sent to the Payment system or CRM by the seeder. To send them on purpose:
`php artisan integration:retry-payments --include-unsynced` and `php artisan integration:push-customers`.
