<?php

namespace App\Console\Commands;

use App\Integrations\PaymentSync;
use Illuminate\Console\Command;
use Modules\Sale\Entities\Sale;

class IntegrationRetryPayments extends Command
{
    protected $signature = 'integration:retry-payments
                            {--include-unsynced : Also send older sales that were never sent (created before the integration)}
                            {--limit=200 : Maximum number of sales per run}';

    protected $description = 'Send pending/failed POS sales to the Payment system (safe to repeat: no duplicates)';

    public function handle(PaymentSync $sync): int
    {
        $sales = Sale::query()
            ->where(function ($q) {
                $q->whereIn('payment_sync_status', ['pending', 'failed']);
                if ($this->option('include-unsynced')) {
                    $q->orWhereNull('payment_sync_status');
                }
            })
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        if ($sales->isEmpty()) {
            $this->info('Nothing to sync.');
            return self::SUCCESS;
        }

        $counts = ['synced' => 0, 'pending' => 0, 'failed' => 0];

        foreach ($sales as $sale) {
            $status = $sync->sync($sale);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            $this->line(sprintf('%-10s %-8s %s', $sale->reference, $status, $sale->payment_sync_error ?? ''));

            // Partner unreachable: stop early instead of waiting on every sale
            if ($status === 'failed' && str_contains((string) $sale->payment_sync_error, 'unreachable')) {
                $this->warn('Payment system unreachable - stopping; the next scheduled run will continue.');
                break;
            }
        }

        $this->info("Synced {$counts['synced']}, pending {$counts['pending']}, failed {$counts['failed']}.");

        return self::SUCCESS;
    }
}
