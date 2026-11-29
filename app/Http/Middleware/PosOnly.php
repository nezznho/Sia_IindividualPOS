<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * POS scope guard (SIA AS-IS processes).
 *
 * Kept in POS: products/categories, stock adjustments and purchases
 * (receiving, so POS still works when the Inventory system is offline),
 * suppliers, POS checkout and sales, sale payments, customers, quotations
 * (bulk orders), sale returns, daily summary and sales/purchase reports.
 *
 * Blocked here because they belong to other subsystems or are accounting
 * clutter: expenses (accounting), purchase returns (Inventory/supplier side),
 * profit & loss and payments reports (Payment system), and the manual
 * "Create Sale" form (sales are entered on the POS screen; quotations still
 * convert to sales). The Expense and PurchasesReturn modules are also
 * disabled in modules_statuses.json; their tables are left untouched.
 */
class PosOnly
{
    protected array $blocked = [
        'expenses*', 'expense-categories*',
        'purchase-returns*', 'purchase-return-payments*',
        'profit-loss-report*', 'payments-report*', 'purchases-return-report*',
        'sales/create',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is(...$this->blocked)) {
            abort(404);
        }

        return $next($request);
    }
}
