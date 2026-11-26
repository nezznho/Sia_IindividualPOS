<?php

namespace App\Integrations;

use Illuminate\Support\Str;
use Modules\People\Entities\Customer;
use Modules\Sale\Entities\Sale;
use Throwable;

/**
 * Keeps one Payment-system record per POS sale.
 *
 * Idempotent: the sale reference (e.g. SL-00012) is the order_reference.
 * Before creating, an existing payment with that reference is looked up,
 * so retries never create duplicates.
 */
class PaymentSync
{
    public function __construct(private PaymentClient $client) {}

    /** Create or update the payment for a sale. Returns the new sync status. */
    public function sync(Sale $sale): string
    {
        if (! config('integrations.push_payments')) {
            return (string) $sale->payment_sync_status;
        }

        if (! $this->client->isConfigured()) {
            return $this->mark($sale, 'pending', 'Payment system not configured (PAYMENT_API_BASE_URL / PAYMENT_API_KEY)');
        }

        $payload = $this->payload($sale);

        if ($payload['amount'] < 0.01) {
            return $this->mark($sale, 'failed', 'Sale total is 0; the Payment system requires amount >= 0.01');
        }

        try {
            $id = $sale->external_payment_id;

            if ($id) {
                try {
                    $this->client->update($id, $payload);
                } catch (IntegrationException $e) {
                    if (! $e->isNotFound()) {
                        throw $e;
                    }
                    $id = null; // removed on their side: look up / recreate below
                }
            }

            if (! $id) {
                $existing = $this->client->findByOrderReference($sale->reference);

                if ($existing) {
                    $id = $existing['id'];
                    $this->client->update($id, $payload);
                } else {
                    $created = $this->client->create($payload);
                    $id = $created['id'] ?? null;

                    if (! $id) {
                        throw new IntegrationException('Payment system did not return a payment id');
                    }
                }
            }

            $sale->forceFill([
                'external_payment_id' => (string) $id,
                'payment_sync_status' => 'synced',
                'payment_synced_at'   => now(),
                'payment_sync_error'  => null,
            ])->saveQuietly();

            return 'synced';
        } catch (Throwable $e) {
            return $this->mark($sale, 'failed', $e->getMessage());
        }
    }

    /**
     * Sale deleted or voided: mark its payment "failed" with a note.
     * The payment record is kept, never deleted.
     */
    public function void(int $saleId, ?string $externalId, string $reference, string $reason): bool
    {
        if (! config('integrations.push_payments') || ! $this->client->isConfigured()) {
            return false;
        }

        try {
            if (! $externalId) {
                $externalId = $this->client->findByOrderReference($reference)['id'] ?? null;
            }

            if (! $externalId) {
                return true; // nothing was ever sent
            }

            $this->client->update($externalId, [
                'status'           => 'failed',
                'reference_number' => Str::limit("POS-SALE-{$saleId} VOID: {$reason}", 255, ''),
            ]);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public function payload(Sale $sale): array
    {
        $customer = $sale->customer_id ? Customer::find($sale->customer_id) : null;

        return [
            'order_reference'  => $sale->reference,
            'amount'           => round((float) $sale->total_amount, 2),
            'payment_method'   => $sale->payment_method ?: 'Cash',
            'status'           => $sale->payment_status === 'Paid' ? 'paid' : 'pending',
            'reference_number' => "POS-SALE-{$sale->id}",
            'source'           => 'pos',
            'customer_name'    => $sale->customer_name ?: $customer?->customer_name,
            'customer_email'   => $customer?->customer_email,
            'description'      => "GreenCart POS sale {$sale->reference}",
        ];
    }

    private function mark(Sale $sale, string $status, ?string $error): string
    {
        $sale->forceFill([
            'payment_sync_status' => $status,
            'payment_sync_error'  => $error ? Str::limit($error, 490) : null,
        ])->saveQuietly();

        return $status;
    }
}
