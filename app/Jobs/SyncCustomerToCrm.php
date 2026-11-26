<?php

namespace App\Jobs;

use App\Integrations\CrmSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\People\Entities\Customer;

/**
 * Push one POS customer to the CRM as a contact. Failures are stored on the
 * customer (crm_sync_status = failed) and retried by the scheduler.
 */
class SyncCustomerToCrm implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $customerId) {}

    public function handle(CrmSync $sync): void
    {
        if ($customer = Customer::find($this->customerId)) {
            $sync->sync($customer);
        }
    }
}
