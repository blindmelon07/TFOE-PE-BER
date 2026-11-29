<?php

namespace App\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes created/updated/deleted/restored events of the model to the audit trail.
 *
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::registerModelEvent($event, function (Model $model) use ($event): void {
                app(AuditLogger::class)->recordModelEvent($event, $model);
            });
        }

        if (method_exists(static::class, 'restored')) {
            static::registerModelEvent('restored', function (Model $model): void {
                app(AuditLogger::class)->recordModelEvent('restored', $model);
            });
        }
    }
}
