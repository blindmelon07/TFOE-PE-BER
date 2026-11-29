<?php

namespace App\Reports;

use App\Models\Chapter;
use App\Models\District;

/**
 * Shared filter option lists for reports. Options follow the signed-in officer's jurisdiction.
 */
class ReportOptions
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public static function districts(): array
    {
        return array_values(District::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (District $district): array => ['value' => $district->id, 'label' => $district->name])
            ->all());
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function chapters(): array
    {
        return array_values(Chapter::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Chapter $chapter): array => ['value' => $chapter->id, 'label' => $chapter->name])
            ->all());
    }
}
