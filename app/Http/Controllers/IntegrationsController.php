<?php

namespace App\Http\Controllers;

use App\Integrations\CrmClient;
use App\Integrations\CrmSync;
use App\Integrations\IntegrationClient;
use App\Integrations\InventoryClient;
use App\Integrations\MarketingClient;
use App\Integrations\PaymentClient;
use App\Integrations\PaymentSync;
use App\Models\IntegrationLog;
use Modules\People\Entities\Customer;
use Modules\Product\Entities\Product;
use Modules\Sale\Entities\Sale;

class IntegrationsController extends Controller
{
    /** @return array<string, IntegrationClient> */
    private function clients(): array
    {
        return [
            'payment'   => PaymentClient::make(),
            'crm'       => CrmClient::make(),
            'inventory' => InventoryClient::make(),
            'marketing' => MarketingClient::make(),
        ];
    }

    private function client(string $system): IntegrationClient
    {
        return $this->clients()[$system] ?? abort(404);
    }

    // GET /integrations  (Settings > Integrations, admin only)
    public function index()
    {
        $systems = collect($this->clients())->map(fn (IntegrationClient $c, $key) => [
            'key'          => $key,
            'label'        => $c->label(),
            'owner'        => $c->config('owner'),
            'base_url'     => $c->baseUrl(),
            'configured'   => $c->isConfigured(),
            'key_masked'   => $c->maskedKey(),
            'health'       => $c->isConfigured() ? $c->health() : null,
            'last_success' => $c->lastSuccessAt(),
            'logs'         => IntegrationLog::where('system', $key)->latest('id')->limit(20)->get(),
        ]);

        $stats = [
            'payment' => Sale::selectRaw('payment_sync_status as status, count(*) as total')->groupBy('payment_sync_status')->pluck('total', 'status'),
            'crm'     => Customer::selectRaw('crm_sync_status as status, count(*) as total')->groupBy('crm_sync_status')->pluck('total', 'status'),
        ];

        return view('integrations.index', compact('systems', 'stats'));
    }

    // POST /integrations/{system}/test
    public function test(string $system)
    {
        $client = $this->client($system);
        $health = $client->health();

        $health['ok']
            ? toast("{$client->label()}: connected (HTTP {$health['status']}, {$health['ms']} ms)", 'success')
            : toast("{$client->label()}: failed - " . ($health['error'] ?? 'HTTP ' . $health['status']), 'error');

        return redirect()->route('integrations.index');
    }

    // POST /integrations/{system}/sync
    public function sync(string $system)
    {
        $client  = $this->client($system);
        $message = match ($system) {
            'payment'   => $this->syncPayments(),
            'crm'       => $this->syncCustomers(),
            'inventory' => $this->refreshInventory(),
            'marketing' => $this->refreshMarketing(),
        };

        toast("{$client->label()}: {$message}", 'info');

        return redirect()->route('integrations.index');
    }

    // GET /warehouse/low-stock  (Products > Warehouse Low Stock)
    public function lowStock()
    {
        $inventory = InventoryClient::make();
        $items     = $inventory->items();
        $low       = $inventory->lowStockItems();

        $products = Product::with('category')
            ->whereColumn('product_quantity', '<=', 'product_stock_alert')
            ->orderBy('product_name')
            ->get()
            ->map(fn ($p) => [
                'product'   => $p,
                'warehouse' => $inventory->stockFor($p->product_code, $p->product_name),
            ]);

        return view('integrations.low-stock', [
            'products'          => $products,
            'inventoryOk'       => $items['ok'],
            'inventoryError'    => $items['error'],
            'warehouseLowStock' => $low['items'],
        ]);
    }

    private function syncPayments(): string
    {
        $sync   = app(PaymentSync::class);
        $sales  = Sale::whereIn('payment_sync_status', ['pending', 'failed'])->orderBy('id')->limit(25)->get();
        $synced = 0;

        foreach ($sales as $sale) {
            if ($sync->sync($sale) === 'synced') {
                $synced++;
            } elseif (str_contains((string) $sale->payment_sync_error, 'unreachable') || $sale->payment_sync_status === 'pending') {
                break; // down or not configured: don't wait on every sale
            }
        }

        return $sales->isEmpty() ? 'nothing pending.' : "synced {$synced} of {$sales->count()} sale(s).";
    }

    private function syncCustomers(): string
    {
        $sync      = app(CrmSync::class);
        $customers = Customer::where(fn ($q) => $q->whereIn('crm_sync_status', ['pending', 'failed'])->orWhereNull('crm_sync_status'))
            ->orderBy('id')->limit(25)->get();
        $synced    = 0;

        foreach ($customers as $customer) {
            if ($sync->sync($customer) === 'synced') {
                $synced++;
            } elseif ($customer->crm_sync_status === 'pending' || str_contains((string) $customer->crm_sync_error, 'unreachable')) {
                break;
            }
        }

        return $customers->isEmpty() ? 'nothing pending.' : "synced {$synced} of {$customers->count()} customer(s).";
    }

    private function refreshInventory(): string
    {
        $client = InventoryClient::make();
        $client->forgetCache();
        $items = $client->items(true);

        return $items['ok'] ? 'cache refreshed, ' . count($items['items']) . ' warehouse item(s).' : 'refresh failed - ' . $items['error'];
    }

    private function refreshMarketing(): string
    {
        $promos = MarketingClient::make()->activePromotions(true);

        return $promos['ok'] ? 'cache refreshed, ' . count($promos['items']) . ' active promotion(s).' : 'refresh failed - ' . $promos['error'];
    }
}
