<?php

namespace App\Integrations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dispatches an integration job once the current DB transaction commits
 * (immediately if there is none). Any error is swallowed and logged, so
 * saving a sale or customer can never fail because of a partner system -
 * also when QUEUE_CONNECTION=sync runs the job inline.
 */
class Dispatch
{
    public static function afterCommit(object $job): void
    {
        try {
            DB::afterCommit(function () use ($job) {
                try {
                    dispatch($job)->afterCommit();
                } catch (Throwable $e) {
                    Log::warning('Integration job failed to dispatch: ' . $e->getMessage(), ['job' => $job::class]);
                }
            });
        } catch (Throwable $e) {
            Log::warning('Integration job could not be scheduled: ' . $e->getMessage(), ['job' => $job::class]);
        }
    }
}
