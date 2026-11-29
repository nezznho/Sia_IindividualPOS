<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Modules\People\Entities\Customer;
use Modules\Product\Entities\Product;
use Modules\Quotation\Entities\Quotation;
use Modules\Sale\Entities\Sale;
use Modules\SalesReturn\Entities\SaleReturn;

/**
 * Daily sales figures (AS-IS Process 9). One source of truth for the
 * dashboard and GET /api/v1/summary, so both always show the same numbers.
 * All amounts are in pesos (PHP), as floats.
 */
class DailySummary
{
    public static function for(?string $date = null): array
    {
        $date  = Carbon::parse($date ?: now())->toDateString();
        $sales = Sale::whereDate('date', $date)->get();
        $returns = SaleReturn::whereDate('date', $date)->get();

        $money = fn ($value) => round((float) $value, 2);

        return [
            // Original fields (unchanged)
            'date'            => $date,
            'sales_count'     => $sales->count(),
            'total_sales'     => $money($sales->sum('total_amount')),
            'total_paid'      => $money($sales->sum('paid_amount')),
            'total_due'       => $money($sales->sum('due_amount')),
            'products_count'  => Product::count(),
            'low_stock_count' => Product::whereColumn('product_quantity', '<=', 'product_stock_alert')->count(),
            'customers_count' => Customer::count(),

            // Added fields
            'currency'          => 'PHP',
            'by_payment_status' => collect(['Paid', 'Partial', 'Unpaid'])
                ->mapWithKeys(fn ($s) => [$s => [
                    'count' => $sales->where('payment_status', $s)->count(),
                    'total' => $money($sales->where('payment_status', $s)->sum('total_amount')),
                ]]),
            'by_payment_method' => $sales->groupBy(fn ($s) => $s->payment_method ?: 'Other')
                ->map(fn ($group) => [
                    'count' => $group->count(),
                    'total' => $money($group->sum('total_amount')),
                    'paid'  => $money($group->sum('paid_amount')),
                ]),
            'returns_count'     => $returns->count(),
            'returns_total'     => $money($returns->sum('total_amount')),
            'quotations_count'  => Quotation::whereDate('date', $date)->count(),
            'low_stock_products' => Product::whereColumn('product_quantity', '<=', 'product_stock_alert')
                ->orderBy('product_quantity')
                ->get(['id', 'product_name', 'product_code', 'product_quantity', 'product_stock_alert', 'product_unit'])
                ->map(fn ($p) => [
                    'id'          => $p->id,
                    'name'        => $p->product_name,
                    'code'        => $p->product_code,
                    'stock'       => (int) $p->product_quantity,
                    'stock_alert' => (int) $p->product_stock_alert,
                    'unit'        => $p->product_unit,
                ]),
        ];
    }
}
