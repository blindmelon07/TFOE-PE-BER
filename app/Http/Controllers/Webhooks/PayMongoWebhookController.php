<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPayMongoEvent;
use App\Models\PaymongoWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayMongoWebhookController extends Controller
{
    /**
     * Store the (already signature-verified) event and process it asynchronously.
     * Duplicate deliveries are acknowledged without being processed again.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $eventId = (string) $request->input('data.id');

        if ($eventId === '') {
            return response()->json(['message' => 'Missing event id.'], 422);
        }

        $event = PaymongoWebhookEvent::query()->firstOrCreate(['event_id' => $eventId], [
            'type' => (string) $request->input('data.attributes.type'),
            'livemode' => (bool) $request->input('data.attributes.livemode'),
            'payload' => $request->all(),
        ]);

        if ($event->wasRecentlyCreated) {
            ProcessPayMongoEvent::dispatch($event->id);
        }

        return response()->json(['received' => true]);
    }
}
