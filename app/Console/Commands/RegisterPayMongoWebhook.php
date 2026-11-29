<?php

namespace App\Console\Commands;

use App\Services\PayMongo\PayMongoClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

#[Signature('paymongo:webhook
    {url? : Public base URL of this app (defaults to the running ngrok tunnel)}
    {--fresh : Disable the existing webhook and create a new one (issues a new signing secret)}')]
#[Description('Create or update the PayMongo webhook that points to this app and store its signing secret in .env')]
class RegisterPayMongoWebhook extends Command
{
    /**
     * Webhook events the application handles.
     *
     * @var list<string>
     */
    public const array EVENTS = ['checkout_session.payment.paid'];

    public const string PATH = '/webhooks/paymongo';

    public function handle(PayMongoClient $paymongo): int
    {
        if (! $paymongo->isConfigured()) {
            $this->components->error('Set PAYMONGO_SECRET_KEY in .env first.');

            return self::FAILURE;
        }

        $baseUrl = $this->argument('url') ?: $this->ngrokUrl();

        if ($baseUrl === null) {
            $this->components->error('No URL given and no running ngrok tunnel found. Start one with: ngrok http 8000');

            return self::FAILURE;
        }

        $endpoint = rtrim((string) $baseUrl, '/').self::PATH;

        if (! str_starts_with($endpoint, 'https://')) {
            $this->components->error('PayMongo requires an https:// webhook URL.');

            return self::FAILURE;
        }

        try {
            $existing = collect($paymongo->listWebhooks())
                ->first(fn (array $webhook): bool => str_ends_with((string) ($webhook['attributes']['url'] ?? ''), self::PATH));

            if ($existing !== null && ! $this->option('fresh')) {
                if (blank(config('services.paymongo.webhook_secret'))) {
                    $this->components->warn('A webhook already exists but PAYMONGO_WEBHOOK_SECRET is empty. PayMongo only shows the secret on creation.');
                    $this->components->warn('Re-run with --fresh to create a new webhook and store its secret.');

                    return self::FAILURE;
                }

                $paymongo->updateWebhook($existing['id'], $endpoint, self::EVENTS);

                if (($existing['attributes']['status'] ?? 'enabled') !== 'enabled') {
                    $paymongo->toggleWebhook($existing['id'], 'enable');
                }

                $this->components->info("Webhook {$existing['id']} now points to {$endpoint}");

                return self::SUCCESS;
            }

            if ($existing !== null) {
                if (($existing['attributes']['status'] ?? null) === 'enabled') {
                    $paymongo->toggleWebhook($existing['id'], 'disable');
                }

                // PayMongo rejects two webhooks with the same URL (even disabled ones), so park the old one elsewhere.
                $paymongo->updateWebhook($existing['id'], rtrim((string) $baseUrl, '/').'/webhooks/retired/'.now()->format('YmdHis'), self::EVENTS);
                $this->components->info("Disabled and retired old webhook {$existing['id']}.");
            }

            $webhook = $paymongo->createWebhook($endpoint, self::EVENTS);
        } catch (RequestException $exception) {
            $this->components->error('PayMongo rejected the request: '.$exception->response->body());

            return self::FAILURE;
        } catch (ConnectionException $exception) {
            $this->components->error('Could not reach PayMongo: '.$exception->getMessage());

            return self::FAILURE;
        }

        $secret = (string) ($webhook['attributes']['secret_key'] ?? '');

        if ($secret === '' || ! $this->writeEnv('PAYMONGO_WEBHOOK_SECRET', $secret)) {
            $this->components->warn('Webhook created, but the secret could not be saved. Set PAYMONGO_WEBHOOK_SECRET manually from the PayMongo dashboard.');

            return self::FAILURE;
        }

        Artisan::call('config:clear');

        $this->components->info("Webhook {$webhook['id']} created for {$endpoint}. Signing secret saved to .env.");

        return self::SUCCESS;
    }

    /**
     * Public https URL of the local ngrok agent, if one is running.
     */
    private function ngrokUrl(): ?string
    {
        try {
            $tunnels = Http::timeout(3)->get('http://127.0.0.1:4040/api/tunnels')->json('tunnels', []);
        } catch (ConnectionException) {
            return null;
        }

        foreach (is_array($tunnels) ? $tunnels : [] as $tunnel) {
            $publicUrl = is_array($tunnel) ? ($tunnel['public_url'] ?? null) : null;

            if (is_string($publicUrl) && str_starts_with($publicUrl, 'https://')) {
                return $publicUrl;
            }
        }

        return null;
    }

    private function writeEnv(string $key, string $value): bool
    {
        $path = $this->laravel->environmentFilePath();
        $contents = @file_get_contents($path);

        if ($contents === false) {
            return false;
        }

        $line = "{$key}={$value}";
        $updated = preg_match("/^{$key}=.*$/m", $contents)
            ? preg_replace_callback("/^{$key}=.*$/m", fn (): string => $line, $contents)
            : rtrim($contents).PHP_EOL.$line.PHP_EOL;

        return $updated !== null && file_put_contents($path, $updated) !== false;
    }
}
