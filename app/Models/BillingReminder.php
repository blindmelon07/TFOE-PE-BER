<?php

namespace App\Models;

use App\Enums\ReminderKind;
use Database\Factories\BillingReminderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A dues reminder emailed to a member about one billing. Automatic reminders have no sender.
 *
 * @property int $id
 * @property int $billing_id
 * @property ReminderKind $kind
 * @property string $email
 * @property int|null $sent_by
 * @property Carbon $created_at
 * @property-read Billing $billing
 * @property-read User|null $sender
 */
#[Fillable(['billing_id', 'kind', 'email', 'sent_by'])]
class BillingReminder extends Model
{
    /** @use HasFactory<BillingReminderFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ReminderKind::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Billing, $this>
     */
    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
