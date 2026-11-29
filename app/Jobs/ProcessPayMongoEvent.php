<?php

namespace App\Jobs;

use App\Actions\Payment\SyncCheckoutStatusAction;
use App\Models\Payment;
use App\Models\PaymongoWebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies a stored PayMongo webhook event to the matching local payment.
 */
class ProcessPayMongoEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 120, 600];

    public function __construct(public int $webhookEventId) {}

    public function handle(SyncCheckoutStatusAction $sync): void
    {
        $event = PaymongoWebhookEvent::query()->find($this->webhookEventId);

        if ($event === null || $event->processed_at !== null) {
            return;
        }

        if (str_starts_with($event->type, 'checkout_session.')) {
            /** @var array<string, mixed> $session */
            $session = $event->payload['data']['attributes']['data'] ?? [];
            $sessionAttributes = (array) ($session['attributes'] ?? []);

            $payment = Payment::query()->where('paymongo_checkout_id', $session['id'] ?? null)->first()
                ?? Payment::query()->where('reference_no', $sessionAttributes['reference_number'] ?? null)->first();

            if ($payment === null) {
                Log::warning('PayMongo webhook references an unknown checkout session.', ['event' => $event->event_id]);
            } else {
                $sync->apply($payment, $sessionAttributes);
            }
        }

        $event->update(['processed_at' => now(), 'error' => null]);
    }

    public function failed(Throwable $exception): void
    {
        PaymongoWebhookEvent::query()->whereKey($this->webhookEventId)->update(['error' => mb_substr($exception->getMessage(), 0, 1000)]);
    }
}
