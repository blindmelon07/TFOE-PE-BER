<?php

namespace App\Http\Middleware;

use App\Services\PayMongo\WebhookSignature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyPayMongoSignature
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.paymongo.webhook_secret');

        $verifier = new WebhookSignature($secret, (int) config('services.paymongo.webhook_tolerance'));

        if ($secret === '' || ! $verifier->verify((string) $request->header('Paymongo-Signature'), $request->getContent())) {
            Log::warning('Rejected PayMongo webhook with an invalid signature.', ['ip' => $request->ip()]);

            abort(401, 'Invalid signature.');
        }

        return $next($request);
    }
}
