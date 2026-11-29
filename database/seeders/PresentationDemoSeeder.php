<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Adjustment\Entities\AdjustedProduct;
use Modules\Adjustment\Entities\Adjustment;
use Modules\Currency\Entities\Currency;
use Modules\People\Entities\Customer;
use Modules\People\Entities\Supplier;
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Purchase\Entities\Purchase;
use Modules\Purchase\Entities\PurchaseDetail;
use Modules\Purchase\Entities\PurchasePayment;
use Modules\Quotation\Entities\Quotation;
use Modules\Quotation\Entities\QuotationDetails;
use Modules\Sale\Entities\Sale;
use Modules\Sale\Entities\SaleDetails;
use Modules\Sale\Entities\SalePayment;
use Modules\SalesReturn\Entities\SaleReturn;
use Modules\SalesReturn\Entities\SaleReturnDetail;
use Modules\SalesReturn\Entities\SaleReturnPayment;
use Modules\Setting\Entities\Setting;
use Modules\Setting\Entities\Unit;

/**
 * Presentation / defense demo data for GreenCart POS (Philippine Peso).
 *
 *   php artisan db:seed --class="Database\Seeders\PresentationDemoSeeder" --force
 *
 * - Safe to run again: records are matched by code / email / a [DEMO-xxx]
 *   marker in their note, so nothing is duplicated. Re-running moves the
 *   demo transactions to dates relative to TODAY, so the dashboard and
 *   GET /api/v1/summary always show figures for "today".
 * - Never deletes anything; users, roles, API keys and integration settings
 *   are not touched. Settings are only changed where they still hold the
 *   factory defaults (currency is set to PHP ₱).
 * - Does NOT push the demo sales/customers to the Payment system or CRM
 *   unless DEMO_SEED_PUSH=true is set. To push them later on purpose:
 *   php artisan integration:retry-payments --include-unsynced
 *   php artisan integration:push-customers
 */
class PresentationDemoSeeder extends Seeder
{
    private array $products = [];
    private array $customers = [];
    private array $suppliers = [];

    public function run(): void
    {
        if (! filter_var(env('DEMO_SEED_PUSH', false), FILTER_VALIDATE_BOOLEAN)) {
            config(['integrations.push_payments' => false, 'integrations.push_customers_to_crm' => false]);
        }

        DB::transaction(function () {
            $this->settings();
            $this->units();
            $this->catalogue();
            $this->people();
            $this->sales();
            $this->quotation();
            $this->saleReturn();
            $this->purchase();
            $this->adjustment();
        });

        cache()->forget('settings');

        $this->command?->info('GreenCart demo data ready. Today: ' . now()->toDateString());
    }

    // ---------------------------------------------------------------- settings

    private function settings(): void
    {
        $php = Currency::updateOrCreate(
            ['code' => 'PHP'],
            ['currency_name' => 'Philippine Peso', 'symbol' => '₱', 'thousand_separator' => ',', 'decimal_separator' => '.', 'exchange_rate' => null]
        );

        $setting = Setting::first();
        if (! $setting) {
            return;
        }

        $updates = ['default_currency_id' => $php->id, 'default_currency_position' => 'prefix'];

        // Replace factory defaults only (never a value someone typed in)
        $defaults = [
            'company_name'    => [['Triangle POS'], 'GreenCart Grocery'],
            'company_email'   => [['company@test.com'], 'hello@greencart.ph'],
            'company_phone'   => [['012345678901'], '0917 800 1234'],
            'company_address' => [['Tangail, Bangladesh', 'Calapan City, Oriental Mindoro, Philippines'], 'J.P. Rizal St., Brgy. San Vicente, Calapan City, Oriental Mindoro'],
        ];
        foreach ($defaults as $field => [$old, $new]) {
            if (in_array($setting->{$field}, $old, true)) {
                $updates[$field] = $new;
            }
        }
        if (preg_match('/Fahim|Triangle/i', (string) $setting->footer_text)) {
            $updates['footer_text'] = 'GreenCart POS';
        }

        $setting->update($updates);
    }

    private function units(): void
    {
        foreach (['PC' => 'Piece', 'PACK' => 'Pack', 'BOTTLE' => 'Bottle', 'SACK' => 'Sack', 'BOX' => 'Box'] as $short => $name) {
            Unit::updateOrCreate(['short_name' => $short], ['name' => $name, 'operator' => '*', 'operation_value' => 1]);
        }
    }

    // --------------------------------------------------------------- catalogue

    private function catalogue(): void
    {
        $categories = [
            'BEV'  => 'Beverages',
            'RICE' => 'Rice & Grains',
            'CAN'  => 'Canned Goods',
            'SNK'  => 'Snacks & Biscuits',
            'DHH'  => 'Dairy & Household',
        ];
        $catIds = [];
        foreach ($categories as $code => $name) {
            $catIds[$code] = Category::updateOrCreate(['category_code' => $code], ['category_name' => $name])->id;
        }

        // code => [category, name, unit, cost, price, stock (after demo sales), alert]
        $items = [
            'BEV-001' => ['BEV', 'Coca-Cola 1.5L', 'BOTTLE', 62, 75, 45, 12],
            'BEV-002' => ['BEV', 'C2 Green Tea Apple 500ml', 'BOTTLE', 19, 25, 56, 15],
            'BEV-003' => ['BEV', 'Nescafe Classic 200g', 'PACK', 160, 189, 5, 8],
            'BEV-004' => ['BEV', 'Absolute Distilled Water 1L', 'BOTTLE', 15, 20, 114, 24],
            'RICE-001' => ['RICE', 'Sinandomeng Rice 25kg', 'SACK', 1150, 1350, 12, 5],
            'RICE-002' => ['RICE', 'Jasmine Rice 50kg', 'SACK', 2150, 2450, 3, 4],
            'RICE-003' => ['RICE', 'Dinorado Rice 5kg', 'PACK', 290, 340, 21, 6],
            'CAN-001' => ['CAN', 'Century Tuna Flakes in Oil 155g', 'PC', 32, 38, 81, 24],
            'CAN-002' => ['CAN', 'Argentina Corned Beef 260g', 'PC', 52, 62, 9, 12],
            'CAN-003' => ['CAN', 'Ligo Sardines in Tomato Sauce 155g', 'PC', 21, 26, 126, 30],
            'SNK-001' => ['SNK', 'SkyFlakes Crackers 10 x 25g', 'PACK', 48, 58, 37, 10],
            'SNK-002' => ['SNK', 'Piattos Cheese 85g', 'PC', 30, 36, 53, 12],
            'SNK-003' => ['SNK', 'Lucky Me! Pancit Canton 60g', 'PC', 14, 18, 95, 24],
            'SNK-004' => ['SNK', 'Lucky Me! Pancit Canton (Box of 72)', 'BOX', 980, 1150, 2, 3],
            'DHH-001' => ['DHH', 'Alaska Evaporated Milk 370ml', 'PC', 30, 36, 34, 20],
            'DHH-002' => ['DHH', 'Bear Brand Powdered Milk 320g', 'PACK', 155, 182, 15, 6],
            'DHH-003' => ['DHH', 'Surf Powder Detergent 1kg', 'PACK', 88, 105, 24, 8],
            'DHH-004' => ['DHH', 'Safeguard Bar Soap 135g', 'PC', 40, 48, 4, 10],
        ];

        foreach ($items as $code => [$cat, $name, $unit, $cost, $price, $stock, $alert]) {
            $product = Product::firstOrNew(['product_code' => $code]);
            $product->fill([
                'category_id'               => $catIds[$cat],
                'product_name'              => $name,
                'product_barcode_symbology' => 'C128',
                'product_cost'              => $cost,   // model stores x100
                'product_price'             => $price,  // model stores x100
                'product_unit'              => $unit,
                'product_stock_alert'       => $alert,
                'product_order_tax'         => 0,
                'product_tax_type'          => 1,
            ]);

            // Stock is only set when the product is first created, so re-running
            // never overwrites stock changed by real sales/purchases.
            if (! $product->exists) {
                $product->product_quantity = $stock;
            }

            $product->save();
            $this->products[$code] = $product;
        }
    }

    // ------------------------------------------------------------------ people

    private function people(): void
    {
        // key => [name, email, phone, city, address]
        $customers = [
            'walkin'  => ['Walk-in Customer', 'walkin@greencart.ph', '09170000000', 'Calapan City', 'Counter sale (no customer details)'],
            'maria'   => ['Maria Santos', 'maria.santos@gmail.com', '09171234567', 'Calapan City', 'Brgy. Lalud, Calapan City, Oriental Mindoro'],
            'jose'    => ['Jose Reyes', 'jose.reyes@yahoo.com', '09281234567', 'Naujan', 'Brgy. Poblacion II, Naujan, Oriental Mindoro'],
            'ana'     => ['Ana Villanueva', 'ana.villanueva@gmail.com', '09175550123', 'Pinamalayan', 'Brgy. Zone III, Pinamalayan, Oriental Mindoro'],
            'liza'    => ['Liza Mendoza', 'liza.mendoza@gmail.com', '09281112233', 'Roxas', 'Brgy. Bagumbayan, Roxas, Oriental Mindoro'],
            'rdc'     => ['Ramon dela Cruz (RDC Sari-Sari Store)', 'rdc.sarisari@gmail.com', '09289876543', 'Victoria', 'Brgy. Poblacion I, Victoria, Oriental Mindoro'],
            'bayside' => ['Calapan Bayside Eatery', 'bayside.eatery@gmail.com', '09175678901', 'Calapan City', 'J.P. Rizal St., Brgy. Sto. Nino, Calapan City, Oriental Mindoro'],
        ];
        foreach ($customers as $key => [$name, $email, $phone, $city, $address]) {
            $this->customers[$key] = Customer::updateOrCreate(['customer_email' => $email], [
                'customer_name' => $name, 'customer_phone' => $phone,
                'city' => $city, 'country' => 'Philippines', 'address' => $address,
            ]);
        }

        $suppliers = [
            'mindoro' => ['Mindoro Rice Traders', 'sales@mindororice.ph', '09178881234', 'Calapan City', 'Brgy. Ibaba East, Calapan City, Oriental Mindoro'],
            'luzon'   => ['Luzon Consumer Goods Distributor', 'orders@lcgd.ph', '09285552345', 'Batangas City', 'National Highway, Batangas City, Batangas'],
        ];
        foreach ($suppliers as $key => [$name, $email, $phone, $city, $address]) {
            $this->suppliers[$key] = Supplier::updateOrCreate(['supplier_email' => $email], [
                'supplier_name' => $name, 'supplier_phone' => $phone,
                'city' => $city, 'country' => 'Philippines', 'address' => $address,
            ]);
        }
    }

    // ------------------------------------------------------------------- sales

    private function sales(): void
    {
        // marker => [days ago, customer, method, paid amount (null = full), [code => qty]]
        $sales = [
            'DEMO-S01' => [0, 'maria',   'Cash',          null, ['BEV-001' => 2, 'CAN-001' => 3, 'SNK-001' => 1]],
            'DEMO-S02' => [0, 'walkin',  'GCash',         null, ['BEV-002' => 4, 'SNK-002' => 2, 'SNK-003' => 5]],
            'DEMO-S03' => [0, 'bayside', 'Bank Transfer', 2000, ['RICE-001' => 2, 'DHH-001' => 12]],
            'DEMO-S04' => [0, 'jose',    'Card',          null, ['DHH-002' => 2, 'DHH-003' => 1, 'DHH-004' => 3]],
            'DEMO-S05' => [1, 'rdc',     'Cash',          0,    ['SNK-004' => 2, 'CAN-003' => 24]],
            'DEMO-S06' => [1, 'ana',     'GCash',         null, ['RICE-003' => 1, 'CAN-002' => 4]],
            'DEMO-S07' => [2, 'walkin',  'Cash',          null, ['BEV-004' => 6, 'BEV-003' => 1]],
            'DEMO-S08' => [3, 'bayside', 'Bank Transfer', null, ['RICE-002' => 1, 'DHH-001' => 24]],
            'DEMO-S09' => [5, 'liza',    'Card',          400,  ['DHH-002' => 1, 'BEV-003' => 2, 'SNK-001' => 2]],
            'DEMO-S10' => [6, 'maria',   'GCash',         null, ['CAN-001' => 6, 'BEV-001' => 1]],
        ];

        foreach ($sales as $marker => [$daysAgo, $customerKey, $method, $paid, $lines]) {
            $date     = Carbon::today()->subDays($daysAgo)->toDateString();
            $customer = $this->customers[$customerKey];

            if ($existing = Sale::where('note', 'like', "[{$marker}]%")->first()) {
                $existing->forceFill(['date' => $date])->saveQuietly();
                SalePayment::where('sale_id', $existing->id)->update(['date' => $date]);
                continue;
            }

            $total = $this->total($lines);
            $paid  = $paid ?? $total;
            $due   = $total - $paid;

            $sale = Sale::create([
                'date'                => $date,
                'reference'           => 'SL', // replaced by the model (SL-000xx)
                'customer_id'         => $customer->id,
                'customer_name'       => $customer->customer_name,
                'tax_percentage'      => 0,
                'tax_amount'          => 0,
                'discount_percentage' => 0,
                'discount_amount'     => 0,
                'shipping_amount'     => 0,
                'total_amount'        => $this->cents($total),
                'paid_amount'         => $this->cents($paid),
                'due_amount'          => $this->cents($due),
                'status'              => 'Completed',
                'payment_status'      => $due <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'),
                'payment_method'      => $method,
                'note'                => "[{$marker}] Demo sale",
            ]);

            $this->details(SaleDetails::class, 'sale_id', $sale->id, $lines);

            if ($paid > 0) {
                SalePayment::create([
                    'date'           => $date,
                    'reference'      => 'INV/' . $sale->reference,
                    'amount'         => $paid, // model stores x100
                    'sale_id'        => $sale->id,
                    'payment_method' => $method,
                ]);
            }
        }
    }

    // ------------------------------------------------- quotation / bulk order

    private function quotation(): void
    {
        $marker = 'DEMO-Q01';
        $date   = Carbon::today()->subDay()->toDateString();
        $lines  = ['RICE-001' => 10, 'CAN-001' => 48, 'DHH-001' => 48];

        if ($existing = Quotation::where('note', 'like', "[{$marker}]%")->first()) {
            $existing->forceFill(['date' => $date])->saveQuietly();
            return;
        }

        $customer  = $this->customers['bayside'];
        $quotation = Quotation::create([
            'date'                => $date,
            'reference'           => 'QT',
            'customer_id'         => $customer->id,
            'customer_name'       => $customer->customer_name,
            'tax_percentage'      => 0,
            'tax_amount'          => 0,
            'discount_percentage' => 0,
            'discount_amount'     => 0,
            'shipping_amount'     => 0,
            'total_amount'        => $this->cents($this->total($lines)),
            'status'              => 'Pending',
            'note'                => "[{$marker}] Bulk order for monthly eatery supply (delivery within Calapan City)",
        ]);

        $this->details(QuotationDetails::class, 'quotation_id', $quotation->id, $lines);
    }

    // ------------------------------------------------------------- sale return

    private function saleReturn(): void
    {
        $marker = 'DEMO-R01';
        $date   = Carbon::today()->subDay()->toDateString();
        $lines  = ['CAN-002' => 1];

        if ($existing = SaleReturn::where('note', 'like', "[{$marker}]%")->first()) {
            $existing->forceFill(['date' => $date])->saveQuietly();
            SaleReturnPayment::where('sale_return_id', $existing->id)->update(['date' => $date]);
            return;
        }

        $customer = $this->customers['ana'];
        $total    = $this->total($lines);

        $return = SaleReturn::create([
            'date'                => $date,
            'reference'           => 'SLRN',
            'customer_id'         => $customer->id,
            'customer_name'       => $customer->customer_name,
            'tax_percentage'      => 0,
            'tax_amount'          => 0,
            'discount_percentage' => 0,
            'discount_amount'     => 0,
            'shipping_amount'     => 0,
            'total_amount'        => $this->cents($total),
            'paid_amount'         => $this->cents($total),
            'due_amount'          => 0,
            'status'              => 'Completed',
            'payment_status'      => 'Paid',
            'payment_method'      => 'GCash',
            'note'                => '[' . $marker . '] Dented can returned from demo sale DEMO-S06; refunded via GCash',
        ]);

        $this->details(SaleReturnDetail::class, 'sale_return_id', $return->id, $lines);

        SaleReturnPayment::create([
            'date'           => $date,
            'reference'      => 'INV/' . $return->reference,
            'amount'         => $total,
            'sale_return_id' => $return->id,
            'payment_method' => 'GCash',
        ]);
    }

    // ------------------------------------------------- purchase (receiving)

    private function purchase(): void
    {
        $marker = 'DEMO-P01';
        $date   = Carbon::today()->subDays(4)->toDateString();
        $lines  = ['RICE-001' => 10, 'RICE-003' => 15]; // received at cost

        if ($existing = Purchase::where('note', 'like', "[{$marker}]%")->first()) {
            $existing->forceFill(['date' => $date])->saveQuietly();
            PurchasePayment::where('purchase_id', $existing->id)->update(['date' => $date]);
            return;
        }

        $supplier = $this->suppliers['mindoro'];
        $total    = $this->total($lines, 'cost');

        $purchase = Purchase::create([
            'date'                => $date,
            'reference'           => 'PR',
            'supplier_id'         => $supplier->id,
            'supplier_name'       => $supplier->supplier_name,
            'tax_percentage'      => 0,
            'tax_amount'          => 0,
            'discount_percentage' => 0,
            'discount_amount'     => 0,
            'shipping_amount'     => 0,
            'total_amount'        => $this->cents($total),
            'paid_amount'         => $this->cents($total),
            'due_amount'          => 0,
            'status'              => 'Completed',
            'payment_status'      => 'Paid',
            'payment_method'      => 'Bank Transfer',
            'note'                => "[{$marker}] Weekly rice delivery received at the store",
        ]);

        $this->details(PurchaseDetail::class, 'purchase_id', $purchase->id, $lines, 'cost');

        PurchasePayment::create([
            'date'           => $date,
            'reference'      => 'INV/' . $purchase->reference,
            'amount'         => $total,
            'purchase_id'    => $purchase->id,
            'payment_method' => 'Bank Transfer',
        ]);
    }

    // ------------------------------------------------------ stock adjustment

    private function adjustment(): void
    {
        $marker = 'DEMO-A01';
        $date   = Carbon::today()->subDays(2)->toDateString();

        if ($existing = Adjustment::where('note', 'like', "[{$marker}]%")->first()) {
            $existing->forceFill(['date' => $date])->saveQuietly();
            return;
        }

        $adjustment = Adjustment::create([
            'date'      => $date,
            'reference' => 'ADJ',
            'note'      => "[{$marker}] Monthly stock count: 2 water bottles damaged, 1 bar soap missing",
        ]);

        foreach (['BEV-004' => 2, 'DHH-004' => 1] as $code => $qty) {
            AdjustedProduct::create([
                'adjustment_id' => $adjustment->id,
                'product_id'    => $this->products[$code]->id,
                'quantity'      => $qty,
                'type'          => 'sub',
            ]);
        }
    }

    // ----------------------------------------------------------------- helpers

    private function cents(float $pesos): int
    {
        return (int) round($pesos * 100);
    }

    /** Sum of quantity x price (or cost) in pesos */
    private function total(array $lines, string $priceField = 'price'): float
    {
        $sum = 0;
        foreach ($lines as $code => $qty) {
            $sum += $qty * $this->products[$code]->{"product_{$priceField}"};
        }

        return round($sum, 2);
    }

    /** Line items for sale / quotation / return / purchase detail tables (amounts in centavos) */
    private function details(string $model, string $foreignKey, int $parentId, array $lines, string $priceField = 'price'): void
    {
        foreach ($lines as $code => $qty) {
            $product = $this->products[$code];
            $price   = $product->{"product_{$priceField}"};

            $model::create([
                $foreignKey               => $parentId,
                'product_id'              => $product->id,
                'product_name'            => $product->product_name,
                'product_code'            => $product->product_code,
                'quantity'                => $qty,
                'price'                   => $this->cents($price),
                'unit_price'              => $this->cents($price),
                'sub_total'               => $this->cents($qty * $price),
                'product_discount_amount' => 0,
                'product_discount_type'   => 'fixed',
                'product_tax_amount'      => 0,
            ]);
        }
    }
}
