<?php

namespace App\Integrations;

use Illuminate\Support\Str;
use Modules\People\Entities\Customer;
use Throwable;

/**
 * Pushes POS customers to the CRM as contacts.
 *
 * Idempotent: external_source=pos + external_id=<customer id> are sent (the
 * CRM upserts on them once that is live). Until then the stored
 * crm_contact_id, or an exact email match, is used to update instead of
 * creating a second contact.
 */
class CrmSync
{
    public function __construct(private CrmClient $client) {}

    public function sync(Customer $customer): string
    {
        if (! config('integrations.push_customers_to_crm')) {
            return (string) $customer->crm_sync_status;
        }

        if (! $this->client->isConfigured()) {
            return $this->mark($customer, 'pending', 'CRM not configured (CRM_API_BASE_URL / CRM_API_TOKEN)');
        }

        $payload = $this->payload($customer);

        try {
            $id = $customer->crm_contact_id;

            if ($id) {
                try {
                    $this->client->updateContact($id, $payload);
                } catch (IntegrationException $e) {
                    if (! $e->isNotFound()) {
                        throw $e;
                    }
                    $id = null; // deleted in the CRM: find or recreate
                }
            }

            if (! $id && filled($customer->customer_email)) {
                if ($existing = $this->client->findContactByEmail($customer->customer_email)) {
                    $id = $existing['id'];
                    $this->client->updateContact($id, $payload);
                }
            }

            if (! $id) {
                $id = $this->client->createContact($payload)['id'] ?? null;

                if (! $id) {
                    throw new IntegrationException('CRM did not return a contact id');
                }
            }

            $customer->forceFill([
                'crm_contact_id'  => (string) $id,
                'crm_sync_status' => 'synced',
                'crm_synced_at'   => now(),
                'crm_sync_error'  => null,
            ])->saveQuietly();

            return 'synced';
        } catch (Throwable $e) {
            return $this->mark($customer, 'failed', $e->getMessage());
        }
    }

    public function payload(Customer $customer): array
    {
        [$first, $last] = static::splitName($customer->customer_name);

        $payload = [
            'first_name'      => Str::limit($first, 100, ''),
            'last_name'       => Str::limit($last, 100, ''),
            'email'           => $customer->customer_email ?: null,
            'phone'           => $customer->customer_phone ? Str::limit($customer->customer_phone, 50, '') : null,
            'notes'           => sprintf(
                'City: %s / Country: %s / Address: %s (from GreenCart POS)',
                $customer->city ?: '-', $customer->country ?: '-', $customer->address ?: '-'
            ),
            'external_source' => 'pos',
            'external_id'     => (string) $customer->id,
        ];

        if ($tagId = config('integrations.systems.crm.pos_tag_id')) {
            $payload['tags'] = [(int) $tagId];
        }

        return $payload;
    }

    /** Split at the last space; "-" when there is no last name */
    public static function splitName(?string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        $pos  = strrpos($name, ' ');

        if ($pos === false) {
            return [$name !== '' ? $name : '-', '-'];
        }

        return [substr($name, 0, $pos), substr($name, $pos + 1)];
    }

    private function mark(Customer $customer, string $status, ?string $error): string
    {
        $customer->forceFill([
            'crm_sync_status' => $status,
            'crm_sync_error'  => $error ? Str::limit($error, 490) : null,
        ])->saveQuietly();

        return $status;
    }
}
