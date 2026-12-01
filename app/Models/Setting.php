<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Key/value organization settings. Changes are audited explicitly by the settings controller.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public const string CACHE_KEY = 'settings.all';

    /**
     * Default values used when a setting has not been saved yet.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'org_name' => 'TFOE(PE) Bicol Eagles Region',
        'org_short_name' => 'BER',
        'org_address' => 'District III, Sorsogon City, Philippines',
        'org_email' => '',
        'org_phone' => '',
        'org_logo_path' => '',
        'member_no_prefix' => 'MEM',
        'or_prefix' => 'OR-',
        'president_name' => '',
        'secretary_name' => '',
        'treasurer_name' => '',
        'national_president_name' => '',
        'secretary_general_name' => '',
        'peil_director_name' => '',
        'id_card_validity_years' => '1',
        'good_standing_grace_days' => '30',
        'reminder_days_before_due' => '7',
        'reminder_overdue_interval_days' => '7',
    ];

    /**
     * Get a setting value.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::allValues()[$key] ?? null;

        if ($value === null || $value === '') {
            return $default ?? self::DEFAULTS[$key] ?? $value;
        }

        return $value;
    }

    /**
     * Persist a setting value.
     */
    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        static::forgetCache();
    }

    /**
     * The logo bundled with the application, used until one is uploaded in Settings.
     */
    public const string DEFAULT_LOGO = 'images/logo.png';

    /**
     * Public URL of the organization logo (uploaded logo, or the bundled default).
     */
    public static function logoUrl(): string
    {
        $uploaded = static::get('org_logo_path');

        return filled($uploaded) && Storage::disk('public')->exists($uploaded)
            ? Storage::disk('public')->url($uploaded)
            : asset(self::DEFAULT_LOGO);
    }

    /**
     * Absolute file path of the organization logo, for embedding in PDFs.
     */
    public static function logoFilePath(): ?string
    {
        $uploaded = static::get('org_logo_path');

        if (filled($uploaded) && Storage::disk('public')->exists($uploaded)) {
            return Storage::disk('public')->path($uploaded);
        }

        $bundled = public_path(self::DEFAULT_LOGO);

        return is_file($bundled) ? $bundled : null;
    }

    /**
     * Get all public (non-sequence) settings merged with defaults.
     *
     * @return array<string, string|null>
     */
    public static function publicValues(): array
    {
        $values = array_filter(
            self::allValues(),
            fn (string $key): bool => ! str_starts_with($key, 'sequence.'),
            ARRAY_FILTER_USE_KEY,
        );

        return array_merge(self::DEFAULTS, array_filter($values, fn (?string $value): bool => $value !== null && $value !== ''));
    }

    /**
     * @return array<string, string|null>
     */
    private static function allValues(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => static::query()->pluck('value', 'key')->all());
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
