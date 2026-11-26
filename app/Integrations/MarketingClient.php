<?php

namespace App\Integrations;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Marketing (owner: Malabha) - http://3.107.41.153:3000/api
 * Auth: none on /campaigns yet; x-api-key is sent if MARKETING_API_KEY is set.
 */
class MarketingClient extends IntegrationClient
{
    protected string $system = 'marketing';

    private function cacheKey(): string
    {
        return 'integrations.marketing.promotions.' . md5((string) $this->baseUrl());
    }

    public function forgetCache(): void
    {
        Cache::forget($this->cacheKey());
    }

    /**
     * Campaigns with status "active" and today between start_date and end_date (cached).
     * ['ok' => bool, 'items' => array, 'error' => ?string]
     */
    public function activePromotions(bool $fresh = false): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'items' => [], 'error' => 'Marketing is not configured'];
        }

        if ($fresh) {
            $this->forgetCache();
        }

        if (($cached = Cache::get($this->cacheKey())) !== null) {
            return $cached;
        }

        try {
            // ?status= filter is being added; filtering is done here as well
            $response = $this->send('GET', '/campaigns', query: ['status' => 'active'], interactive: true);

            if ($response->successful()) {
                $today = Carbon::today()->toDateString();
                $list  = $response->json('data', $response->json());

                $items = collect(is_array($list) ? $list : [])
                    ->filter(fn ($c) => is_array($c)
                        && ($c['status'] ?? null) === 'active'
                        && (empty($c['start_date']) || substr($c['start_date'], 0, 10) <= $today)
                        && (empty($c['end_date']) || substr($c['end_date'], 0, 10) >= $today))
                    ->map(fn ($c) => [
                        'id'         => $c['id'] ?? null,
                        'name'       => $c['name'] ?? 'Promotion',
                        'channel'    => $c['channel'] ?? null,
                        'start_date' => isset($c['start_date']) ? substr($c['start_date'], 0, 10) : null,
                        'end_date'   => isset($c['end_date']) ? substr($c['end_date'], 0, 10) : null,
                    ])
                    ->values()
                    ->all();

                $result = ['ok' => true, 'items' => $items, 'error' => null];
            } else {
                $result = ['ok' => false, 'items' => [], 'error' => "HTTP {$response->status()}"];
            }
        } catch (Throwable $e) {
            $result = ['ok' => false, 'items' => [], 'error' => $e->getMessage()];
        }

        Cache::put($this->cacheKey(), $result, now()->addMinutes($result['ok'] ? config('integrations.cache_minutes', 10) : 2));

        return $result;
    }
}
