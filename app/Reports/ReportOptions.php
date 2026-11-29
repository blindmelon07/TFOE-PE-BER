<?php

namespace App\Reports;

use App\Models\Chapter;

/**
 * Shared filter option lists for reports.
 */
class ReportOptions
{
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
