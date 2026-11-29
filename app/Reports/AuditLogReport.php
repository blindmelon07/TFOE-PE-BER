<?php

namespace App\Reports;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AuditLogReport extends Report
{
    public function title(): string
    {
        return 'Audit Trail';
    }

    public function description(): string
    {
        return 'Every recorded change and security event in the system.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'created_at', 'label' => 'Date/Time', 'format' => 'datetime'],
            ['key' => 'user', 'label' => 'User'],
            ['key' => 'event', 'label' => 'Event'],
            ['key' => 'subject', 'label' => 'Record'],
            ['key' => 'description', 'label' => 'Description'],
            ['key' => 'ip_address', 'label' => 'IP Address'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'search', 'label' => 'Search', 'type' => 'text'],
            ['name' => 'user_id', 'label' => 'User', 'type' => 'select', 'options' => array_values(User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user): array => ['value' => $user->id, 'label' => $user->name])->all())],
            ['name' => 'event', 'label' => 'Event', 'type' => 'select', 'options' => self::eventOptions()],
            ['name' => 'auditable_type', 'label' => 'Record type', 'type' => 'select', 'options' => self::typeOptions()],
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function eventOptions(): array
    {
        return array_values(AuditLog::query()->distinct()->orderBy('event')->pluck('event')
            ->map(fn (string $event): array => ['value' => $event, 'label' => str($event)->replace('_', ' ')->title()->toString()])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function typeOptions(): array
    {
        return array_values(AuditLog::query()->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type')
            ->map(fn (string $type): array => ['value' => $type, 'label' => class_basename($type)])
            ->all());
    }

    /**
     * @return Builder<AuditLog>
     */
    public function query(): Builder
    {
        return AuditLog::query()
            ->with('user:id,name')
            ->when($this->filter('search'), fn (Builder $query, mixed $term) => $query->where('description', 'like', "%{$term}%"))
            ->when($this->filter('user_id'), fn (Builder $query, mixed $id) => $query->where('user_id', $id))
            ->when($this->filter('event'), fn (Builder $query, mixed $event) => $query->where('event', $event))
            ->when($this->filter('auditable_type'), fn (Builder $query, mixed $type) => $query->where('auditable_type', $type))
            ->when($this->filter('from'), fn (Builder $query, mixed $date) => $query->where('created_at', '>=', now()->parse($date)->startOfDay()))
            ->when($this->filter('to'), fn (Builder $query, mixed $date) => $query->where('created_at', '<=', now()->parse($date)->endOfDay()))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @param  AuditLog  $row
     */
    protected function mapRow(Model $row): array
    {
        return [
            'created_at' => $row->created_at->toDateTimeString(),
            'user' => $row->user->name ?? 'System',
            'event' => $row->event,
            'subject' => $row->auditable_type ? class_basename($row->auditable_type).' #'.$row->auditable_id : null,
            'description' => $row->description,
            'ip_address' => $row->ip_address,
        ];
    }
}
