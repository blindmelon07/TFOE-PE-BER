<?php

namespace App\Services\PayMongo;

/**
 * Verifies the `Paymongo-Signature` header (format: `t=<timestamp>,te=<test sig>,li=<live sig>`).
 *
 * The signature is HMAC-SHA256 of "{timestamp}.{raw body}" keyed with the webhook secret.
 */
class WebhookSignature
{
    public function __construct(
        private string $secret,
        private int $toleranceSeconds = 300,
    ) {}

    public function verify(string $header, string $payload, ?int $now = null): bool
    {
        $parts = $this->parse($header);

        if (! isset($parts['t']) || ! ctype_digit($parts['t'])) {
            return false;
        }

        $timestamp = (int) $parts['t'];
        $now ??= time();

        if ($this->toleranceSeconds > 0 && abs($now - $timestamp) > $this->toleranceSeconds) {
            return false;
        }

        $expected = $this->sign($timestamp, $payload);

        foreach (['te', 'li'] as $key) {
            if (! empty($parts[$key]) && hash_equals($expected, $parts[$key])) {
                return true;
            }
        }

        return false;
    }

    public function sign(int $timestamp, string $payload): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$payload}", $this->secret);
    }

    /**
     * Build a header value for the given payload (used by tests and local replay tooling).
     */
    public function header(string $payload, ?int $timestamp = null, bool $livemode = false): string
    {
        $timestamp ??= time();
        $signature = $this->sign($timestamp, $payload);

        return $livemode ? "t={$timestamp},te=,li={$signature}" : "t={$timestamp},te={$signature},li=";
    }

    /**
     * @return array<string, string>
     */
    private function parse(string $header): array
    {
        $parts = [];

        foreach (explode(',', $header) as $segment) {
            [$key, $value] = array_pad(explode('=', trim($segment), 2), 2, '');
            $parts[$key] = $value;
        }

        return $parts;
    }
}
