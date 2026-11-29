<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\PayMongo\PayMongoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(PayMongoClient $paymongo): Response
    {
        $this->authorize('settings.manage');

        $settings = Setting::publicValues();

        return Inertia::render('settings/organization', [
            'settings' => $settings,
            'logoUrl' => filled($settings['org_logo_path'] ?? null) ? Storage::disk('public')->url($settings['org_logo_path']) : null,
            'paymongo' => [
                'configured' => $paymongo->isConfigured(),
                'webhook_configured' => filled(config('services.paymongo.webhook_secret')),
                'webhook_url' => route('webhooks.paymongo'),
                'mode' => str_starts_with((string) config('services.paymongo.secret_key'), 'sk_live_') ? 'live' : 'test',
            ],
        ]);
    }

    public function update(SettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $before = Setting::publicValues();
        $values = collect($request->validated())->except('logo')->map(fn (mixed $value): ?string => $value === null ? null : (string) $value);

        $logo = $request->file('logo');
        $logoPath = $logo instanceof UploadedFile ? $logo->store('branding', 'public') : false;

        if ($logoPath !== false) {
            if (filled($before['org_logo_path'] ?? null)) {
                Storage::disk('public')->delete($before['org_logo_path']);
            }

            $values['org_logo_path'] = $logoPath;
        }

        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }

        $changed = $values->filter(fn (?string $value, string $key): bool => ($before[$key] ?? null) !== $value);

        if ($changed->isNotEmpty()) {
            $audit->log(
                'settings_updated',
                null,
                'Organization settings updated',
                $changed->keys()->mapWithKeys(fn (string $key): array => [$key => $before[$key] ?? null])->all(),
                $changed->all(),
            );
        }

        $this->toast('Settings saved.');

        return back();
    }
}
