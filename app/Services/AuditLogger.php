<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Attributes that must never be written to the audit trail in plain text.
     *
     * @var list<string>
     */
    public const array MASKED_ATTRIBUTES = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
        // Government ID numbers on membership applications.
        'gsis_sss_no', 'philhealth_no', 'hdmf_no', 'tin',
    ];

    /**
     * Attributes that carry no audit value.
     *
     * @var list<string>
     */
    public const array IGNORED_ATTRIBUTES = ['created_at', 'updated_at'];

    /**
     * Record an explicit audit event.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'description' => $description !== null ? mb_substr($description, 0, 255) : null,
            'old_values' => $oldValues !== null ? $this->mask($oldValues) : null,
            'new_values' => $newValues !== null ? $this->mask($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
        ]);
    }

    /**
     * Record a model lifecycle event (created, updated, deleted, restored).
     */
    public function recordModelEvent(string $event, Model $model): void
    {
        $label = class_basename($model);

        if ($event === 'updated') {
            $changes = $this->filter($model->getChanges());

            if ($changes === []) {
                return;
            }

            $old = [];

            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }

            $this->log('updated', $model, "{$label} #{$model->getKey()} updated", $old, $changes);

            return;
        }

        $attributes = $this->filter($model->getAttributes());

        match ($event) {
            'created' => $this->log('created', $model, "{$label} #{$model->getKey()} created", null, $attributes),
            'deleted' => $this->log('deleted', $model, "{$label} #{$model->getKey()} deleted", $attributes, null),
            default => $this->log($event, $model, "{$label} #{$model->getKey()} {$event}"),
        };
    }

    /**
     * Remove attributes that carry no audit value.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function filter(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::IGNORED_ATTRIBUTES));
    }

    /**
     * Mask sensitive attributes.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function mask(array $values): array
    {
        foreach (self::MASKED_ATTRIBUTES as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '********';
            }
        }

        return $values;
    }
}
