<?php

namespace App\Integrations;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Inventory / warehouse (owner: Kleyr) - http://15.135.255.11:8080/api
 * Auth: not confirmed yet - header name and key come from .env and are sent if set.
 *
 * Answers are wrapped: {"status":200,"message":"success","data":[...]}
 * An empty list comes back as 404 {"message":"Items not found","data":null}.
 * Field names are not published yet, so several common names are accepted.
 */
class InventoryClient extends IntegrationClient
{
    protected string $system = 'inventory';

    private const CODE_KEYS = ['code', 'item_code', 'sku', 'product_code', 'barcode'];
    private const NAME_KEYS = ['name', 'item_name', 'product_name', 'title'];
    private const QTY_KEYS  = ['quantity', 'stock', 'qty', 'current_stock', 'stock_quantity', 'quantity_on_hand', 'available_quantity'];

    /** All warehouse items (cached). ['ok' => bool, 'items' => array, 'error' => ?string] */
    public function items(bool $fresh = false): array
    {
        return $this->cachedList('/items', $fresh);
    }

    /** Warehouse items at or below their stock limit (cached) */
    public function lowStockItems(bool $fresh = false): array
    {
        return $this->cachedList('/items/stock-limit', $fresh);
    }

    public function forgetCache(): void
    {
        Cache::forget($this->cacheKey('/items'));
        Cache::forget($this->cacheKey('/items/stock-limit'));
    }

    /**
     * Warehouse item for a POS product: matched by code first, then by name.
     * Returns ['quantity' => int|null, 'item' => array] or null when not found.
     */
    public function stockFor(?string $code, ?string $name): ?array
    {
        $result = $this->items();
        if (! $result['ok']) {
            return null;
        }

        $match = null;
        $code  = $this->normalize($code);
        $name  = $this->normalize($name);

        if ($code !== '') {
            $match = collect($result['items'])->first(fn ($i) => $this->normalize(static::field($i, self::CODE_KEYS)) === $code);
        }
        if (! $match && $name !== '') {
            $match = collect($result['items'])->first(fn ($i) => $this->normalize(static::field($i, self::NAME_KEYS)) === $name);
        }

        return $match ? ['quantity' => static::quantity($match), 'item' => $match] : null;
    }

    public static function code(array $item): ?string
    {
        return static::field($item, self::CODE_KEYS);
    }

    public static function name(array $item): ?string
    {
        return static::field($item, self::NAME_KEYS);
    }

    public static function quantity(array $item): ?int
    {
        $value = static::field($item, self::QTY_KEYS);

        return is_numeric($value) ? (int) $value : null;
    }

    private static function field(array $item, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && $item[$key] !== '') {
                return (string) $item[$key];
            }
        }

        return null;
    }

    private function normalize(?string $value): string
    {
        return Str::lower(trim((string) $value));
    }

    private function cacheKey(string $path): string
    {
        return 'integrations.inventory.' . md5($this->baseUrl() . $path);
    }

    private function cachedList(string $path, bool $fresh): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'items' => [], 'error' => 'Inventory is not configured'];
        }

        if ($fresh) {
            Cache::forget($this->cacheKey($path));
        }

        $cached = Cache::get($this->cacheKey($path));
        if ($cached !== null) {
            return $cached;
        }

        try {
            $response = $this->send('GET', $path, interactive: true);

            if ($response->successful()) {
                $data   = $response->json('data', $response->json());
                $result = ['ok' => true, 'items' => array_values(array_filter((array) $data, 'is_array')), 'error' => null];
            } elseif ($response->status() === 404 && Str::contains(Str::lower((string) $response->json('message')), 'not found')) {
                $result = ['ok' => true, 'items' => [], 'error' => null]; // their "empty list" answer
            } else {
                $result = ['ok' => false, 'items' => [], 'error' => "HTTP {$response->status()}"];
            }
        } catch (Throwable $e) {
            $result = ['ok' => false, 'items' => [], 'error' => $e->getMessage()];
        }

        // Success: cache 10 min. Failure: cache 2 min so a down partner costs one slow request, not one per page.
        Cache::put($this->cacheKey($path), $result, now()->addMinutes($result['ok'] ? config('integrations.cache_minutes', 10) : 2));

        return $result;
    }
}
