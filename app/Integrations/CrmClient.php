<?php

namespace App\Integrations;

/**
 * CRM (owner: Mark) - http://15.134.236.34/api/v1
 * Auth: Authorization: Bearer <CRM_API_TOKEN>
 */
class CrmClient extends IntegrationClient
{
    protected string $system = 'crm';

    /** CRM health check lives at http://host/up, outside /api/v1 */
    public function healthUrl(): ?string
    {
        if ($url = $this->config('health_url')) {
            return $url;
        }

        $base = $this->baseUrl();
        if (! $base) {
            return null;
        }

        $parts = parse_url($base);

        return ($parts['scheme'] ?? 'http') . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '') . '/up';
    }

    /** Contact with this exact email (case-insensitive), or null */
    public function findContactByEmail(string $email): ?array
    {
        // ?email= (exact) is being added; ?search= already matches emails.
        // Both are sent and the result is matched exactly here.
        $json = $this->json('GET', '/contacts', query: ['email' => $email, 'search' => $email]);

        foreach ((array) ($json['data'] ?? []) as $contact) {
            if (is_array($contact) && strcasecmp((string) ($contact['email'] ?? ''), $email) === 0) {
                return $contact;
            }
        }

        return null;
    }

    public function createContact(array $payload): array
    {
        return $this->json('POST', '/contacts', $payload)['data'] ?? [];
    }

    public function updateContact(string|int $id, array $payload): array
    {
        return $this->json('PUT', "/contacts/{$id}", $payload)['data'] ?? [];
    }
}
