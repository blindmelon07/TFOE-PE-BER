<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.paymongo.secret_key' => 'sk_test_123',
        'services.paymongo.base_url' => 'https://api.paymongo.test/v1',
        'services.paymongo.webhook_secret' => 'whsk_existing',
    ]);
});

it('points the existing webhook to the new URL', function () {
    Http::fake([
        'api.paymongo.test/v1/webhooks' => Http::response(['data' => [
            ['id' => 'hook_1', 'attributes' => ['url' => 'https://old.ngrok-free.dev/webhooks/paymongo', 'status' => 'enabled']],
        ]]),
        'api.paymongo.test/v1/webhooks/hook_1' => Http::response(['data' => ['id' => 'hook_1', 'attributes' => []]]),
    ]);

    $this->artisan('paymongo:webhook', ['url' => 'https://new.ngrok-free.dev'])->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
        && $request['data']['attributes']['url'] === 'https://new.ngrok-free.dev/webhooks/paymongo');
});

it('refuses to update a webhook when the signing secret is unknown', function () {
    config(['services.paymongo.webhook_secret' => null]);
    Http::fake([
        'api.paymongo.test/v1/webhooks' => Http::response(['data' => [
            ['id' => 'hook_1', 'attributes' => ['url' => 'https://old.ngrok-free.dev/webhooks/paymongo', 'status' => 'enabled']],
        ]]),
    ]);

    $this->artisan('paymongo:webhook', ['url' => 'https://new.ngrok-free.dev'])->assertFailed();

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PUT');
});

it('rejects a non-https URL', function () {
    Http::fake();

    $this->artisan('paymongo:webhook', ['url' => 'http://localhost:8000'])->assertFailed();

    Http::assertNothingSent();
});
