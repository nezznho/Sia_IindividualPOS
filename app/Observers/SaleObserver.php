<?php

namespace App\Observers;

use App\Integrations\Dispatch;
use App\Jobs\SyncSalePayment;
use Modules\Sale\Entities\Sale;

/**
 * Keeps the Payment system in step with POS sales.
 * Covers the POS screen, Sales > Create/Edit and Sale Payments
 * (which updates the sale's paid amount and payment status).
 */
class SaleObserver
{
    /** Fields that change what the Payment system should show */
    private const PAYMENT_FIELDS = ['total_amount', 'paid_amount', 'due_amount', 'payment_status', 'payment_method', 'customer_id', 'status'];

    public function created(Sale $sale): void
    {
        if (! config('integrations.push_payments')) {
            return;
        }

        $sale->forceFill(['payment_sync_status' => 'pending'])->saveQuietly();

        Dispatch::afterCommit(new SyncSalePayment($sale->id));
    }

    public function updated(Sale $sale): void
    {
        if (! config('integrations.push_payments') || ! $sale->wasChanged(self::PAYMENT_FIELDS)) {
            return;
        }

        $sale->forceFill(['payment_sync_status' => 'pending'])->saveQuietly();

        Dispatch::afterCommit(new SyncSalePayment($sale->id));
    }

    public function deleted(Sale $sale): void
    {
        if (! config('integrations.push_payments')) {
            return;
        }

        Dispatch::afterCommit(new SyncSalePayment(
            $sale->id,
            'void',
            $sale->external_payment_id,
            $sale->reference,
            'sale deleted in POS',
        ));
    }
}
