<?php

namespace App\Observers;

use App\Integrations\Dispatch;
use App\Jobs\SyncCustomerToCrm;
use Modules\People\Entities\Customer;

/**
 * Pushes customers to the CRM when they are created or edited.
 */
class CustomerObserver
{
    private const CRM_FIELDS = ['customer_name', 'customer_email', 'customer_phone', 'city', 'country', 'address'];

    public function created(Customer $customer): void
    {
        $this->queue($customer);
    }

    public function updated(Customer $customer): void
    {
        if ($customer->wasChanged(self::CRM_FIELDS)) {
            $this->queue($customer);
        }
    }

    private function queue(Customer $customer): void
    {
        if (! config('integrations.push_customers_to_crm')) {
            return;
        }

        $customer->forceFill(['crm_sync_status' => 'pending'])->saveQuietly();

        Dispatch::afterCommit(new SyncCustomerToCrm($customer->id));
    }
}
