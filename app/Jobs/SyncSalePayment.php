<?php

namespace App\Jobs;

use App\Integrations\PaymentSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Sale\Entities\Sale;

/**
 * Create/update (action "sync") or void (action "void") the Payment-system
 * record of a POS sale. Failures are stored on the sale
 * (payment_sync_status = failed) and retried by integration:retry-payments,
 * so the job itself never throws.
 */
class SyncSalePayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(
        public int $saleId,
        public string $action = 'sync',
        public ?string $externalPaymentId = null,
        public ?string $reference = null,
        public ?string $reason = null,
    ) {}

    public function handle(PaymentSync $sync): void
    {
        if ($this->action === 'void') {
            $sync->void($this->saleId, $this->externalPaymentId, (string) $this->reference, (string) $this->reason);
            return;
        }

        if ($sale = Sale::find($this->saleId)) {
            $sync->sync($sale);
        }
    }
}
