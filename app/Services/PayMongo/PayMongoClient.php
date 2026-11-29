<?php

namespace App\Services\PayMongo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Thin wrapper around the PayMongo REST API (Checkout Sessions).
 *
 * @see https://developers.paymongo.com/reference/checkout-session-resource
 */
class PayMongoClient
{
    /**
     * Create a hosted checkout session.
     *
     * @param  list<array{name: string, amount: int, quantity: int, currency?: string, description?: string}>  $lineItems
     * @param  array<string, string|int>  $metadata
     * @param  array{name?: string, email?: string, phone?: string}  $billing
     * @return array{id: string, checkout_url: string, attributes: array<string, mixed>}
     *
     * @throws RequestException|ConnectionException
     */
    public function createCheckoutSession(
        array $lineItems,
        string $referenceNumber,
        string $description,
        string $successUrl,
        string $cancelUrl,
        array $metadata = [],
        array $billing = [],
    ): array {
        $attributes = array_filter([
            'line_items' => array_map(fn (array $item): array => [
                'currency' => $item['currency'] ?? 'PHP',
                'amount' => $item['amount'],
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'description' => $item['description'] ?? null,
            ], $lineItems),
            'payment_method_types' => array_values(config('services.paymongo.payment_method_types')),
            'reference_number' => $referenceNumber,
            'description' => $description,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'send_email_receipt' => false,
            'show_description' => true,
            'show_line_items' => true,
            'metadata' => $metadata === [] ? null : array_map('strval', $metadata),
            'billing' => array_filter($billing) === [] ? null : array_filter($billing),
        ], fn (mixed $value): bool => $value !== null);

        $response = $this->request()
            ->post('/checkout_sessions', ['data' => ['attributes' => $attributes]])
            ->throw()
            ->json('data');

        return [
            'id' => (string) $response['id'],
            'checkout_url' => (string) $response['attributes']['checkout_url'],
            'attributes' => (array) $response['attributes'],
        ];
    }

    /**
     * Retrieve a checkout session, including its payments.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException|ConnectionException
     */
    public function retrieveCheckoutSession(string $checkoutSessionId): array
    {
        return (array) $this->request()
            ->retry([200, 500, 1000], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429)))
            ->get("/checkout_sessions/{$checkoutSessionId}")
            ->throw()
            ->json('data');
    }

    /**
     * Expire an unpaid checkout session so it can no longer be paid.
     *
     * @throws RequestException|ConnectionException
     */
    public function expireCheckoutSession(string $checkoutSessionId): void
    {
        $this->request()->post("/checkout_sessions/{$checkoutSessionId}/expire")->throw();
    }

    /**
     * @return list<array{id: string, attributes: array<string, mixed>}>
     *
     * @throws RequestException|ConnectionException
     */
    public function listWebhooks(): array
    {
        $data = $this->request()->get('/webhooks')->throw()->json('data', []);

        return array_values(array_map($this->webhookResource(...), is_array($data) ? $data : []));
    }

    /**
     * Register a webhook endpoint. The response includes the signing `secret_key` (only returned on creation).
     *
     * @param  list<string>  $events
     * @return array{id: string, attributes: array<string, mixed>}
     *
     * @throws RequestException|ConnectionException
     */
    public function createWebhook(string $url, array $events): array
    {
        return $this->webhookResource($this->request()
            ->post('/webhooks', ['data' => ['attributes' => ['url' => $url, 'events' => $events]]])
            ->throw()
            ->json('data'));
    }

    /**
     * Point an existing webhook to a new URL (the signing secret stays the same).
     *
     * @param  list<string>  $events
     * @return array{id: string, attributes: array<string, mixed>}
     *
     * @throws RequestException|ConnectionException
     */
    public function updateWebhook(string $webhookId, string $url, array $events): array
    {
        return $this->webhookResource($this->request()
            ->put("/webhooks/{$webhookId}", ['data' => ['attributes' => ['url' => $url, 'events' => $events]]])
            ->throw()
            ->json('data'));
    }

    /**
     * @param  'enable'|'disable'  $action
     *
     * @throws RequestException|ConnectionException
     */
    public function toggleWebhook(string $webhookId, string $action): void
    {
        $this->request()->post("/webhooks/{$webhookId}/{$action}")->throw();
    }

    /**
     * Normalize a webhook resource from the API into a predictable shape.
     *
     * @return array{id: string, attributes: array<string, mixed>}
     */
    private function webhookResource(mixed $resource): array
    {
        $resource = is_array($resource) ? $resource : [];
        $attributes = $resource['attributes'] ?? [];

        return [
            'id' => is_string($resource['id'] ?? null) ? $resource['id'] : '',
            'attributes' => is_array($attributes) ? $attributes : [],
        ];
    }

    public function isConfigured(): bool
    {
        return filled(config('services.paymongo.secret_key'));
    }

    private function request(): PendingRequest
    {
        $secret = config('services.paymongo.secret_key');

        if (blank($secret)) {
            throw new RuntimeException('PayMongo is not configured. Set PAYMONGO_SECRET_KEY in your environment.');
        }

        return Http::baseUrl((string) config('services.paymongo.base_url'))
            ->withBasicAuth((string) $secret, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }
}
