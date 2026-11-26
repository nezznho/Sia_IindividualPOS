<?php

namespace App\Integrations;

/**
 * Payment system (owner: Mater) - http://54.167.123.249/api
 * Auth: X-API-Key header.
 */
class PaymentClient extends IntegrationClient
{
    protected string $system = 'payment';

    /** Existing payment with this exact order_reference, or null */
    public function findByOrderReference(string $reference): ?array
    {
        // ?order_reference= is being added on their side; until then the full
        // list comes back, so always match exactly here.
        $json = $this->json('GET', '/payments', query: ['order_reference' => $reference]);

        $payments = $json['payments'] ?? $json['data'] ?? [];

        foreach ((array) $payments as $payment) {
            if (is_array($payment) && ($payment['order_reference'] ?? null) === $reference) {
                return $payment;
            }
        }

        return null;
    }

    /** POST /payments - returns the payment object (also for duplicate:true answers) */
    public function create(array $payload): array
    {
        $json = $this->json('POST', '/payments', $payload);

        return $json['payment'] ?? $json['data'] ?? $json;
    }

    /** PATCH /payments/{id} */
    public function update(string|int $id, array $payload): array
    {
        $json = $this->json('PATCH', "/payments/{$id}", $payload);

        return $json['payment'] ?? $json['data'] ?? $json;
    }
}
