<?php

namespace App\Console\Commands;

use App\Integrations\CrmSync;
use Illuminate\Console\Command;
use Modules\People\Entities\Customer;

class IntegrationPushCustomers extends Command
{
    protected $signature = 'integration:push-customers
                            {--only-unsynced : Only customers whose CRM sync is pending/failed or never ran}
                            {--limit=500 : Maximum number of customers per run}';

    protected $description = 'Push POS customers to the CRM as contacts (safe to repeat: updates, never duplicates)';

    public function handle(CrmSync $sync): int
    {
        $customers = Customer::query()
            ->when($this->option('only-unsynced'), fn ($q) => $q->where(fn ($q) => $q
                ->whereIn('crm_sync_status', ['pending', 'failed'])
                ->orWhereNull('crm_sync_status')))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        if ($customers->isEmpty()) {
            $this->info('Nothing to push.');
            return self::SUCCESS;
        }

        $counts = ['synced' => 0, 'pending' => 0, 'failed' => 0];

        foreach ($customers as $customer) {
            $status = $sync->sync($customer);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            $this->line(sprintf('#%-6d %-30s %-8s %s', $customer->id, $customer->customer_name, $status, $customer->crm_sync_error ?? ''));

            if ($status === 'pending' || ($status === 'failed' && str_contains((string) $customer->crm_sync_error, 'unreachable'))) {
                $this->warn('CRM not configured or unreachable - stopping; the next scheduled run will continue.');
                break;
            }
        }

        $this->info("Synced {$counts['synced']}, pending {$counts['pending']}, failed {$counts['failed']}.");

        return self::SUCCESS;
    }
}
