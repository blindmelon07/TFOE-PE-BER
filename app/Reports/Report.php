<?php

namespace App\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;

/**
 * Base class for tabular reports. The same definition powers the on-screen preview, PDF, and Excel/CSV exports.
 *
 * @phpstan-type Column array{key: string, label: string, format?: 'text'|'money'|'date'|'datetime'|'number', align?: 'left'|'right'}
 * @phpstan-type Filter array{name: string, label: string, type: 'select'|'date'|'text'|'member'|'boolean', options?: list<array{value: string|int, label: string}>, required?: bool}
 * @phpstan-type SummaryItem array{label: string, value: int|float|string, format?: 'money'|'number'|'text'}
 */
abstract class Report
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(protected array $filters = []) {}

    abstract public function title(): string;

    abstract public function description(): string;

    /**
     * @return list<Column>
     */
    abstract public function columns(): array;

    /**
     * @return list<Filter>
     */
    abstract public function filterFields(): array;

    /**
     * @return Builder<covariant Model>
     */
    abstract protected function query(): Builder;

    /**
     * Turn a query row into a flat record keyed by column key.
     *
     * @return array<string, mixed>
     */
    abstract protected function mapRow(Model $row): array;

    /**
     * Download formats offered for this report.
     *
     * @return list<'pdf'|'xlsx'|'csv'>
     */
    public function exportFormats(): array
    {
        return ['pdf', 'xlsx', 'csv'];
    }

    /**
     * Whether the report needs the "financial reports" permission.
     */
    public function isFinancial(): bool
    {
        return false;
    }

    /**
     * Totals and key figures shown above the table.
     *
     * @return list<SummaryItem>
     */
    public function summary(): array
    {
        return [];
    }

    /**
     * Whether required filters are present (e.g. a member for a statement of account).
     */
    public function isReady(): bool
    {
        foreach ($this->filterFields() as $field) {
            if (($field['required'] ?? false) && blank($this->filters[$field['name']] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(int $perPage = 25): LengthAwarePaginator
    {
        if (! $this->isReady()) {
            return new Paginator([], 0, $perPage);
        }

        return $this->query()
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Model $row): array => $this->mapRow($row));
    }

    /**
     * All rows, streamed from the database.
     *
     * @return Enumerable<int, array<string, mixed>>
     */
    public function rows(): Enumerable
    {
        if (! $this->isReady()) {
            return new Collection;
        }

        return $this->query()->cursor()->map(fn (Model $row): array => $this->mapRow($row));
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * Human-readable description of the active filters (printed on exports).
     */
    public function filterSummary(): string
    {
        $parts = [];

        foreach ($this->filterFields() as $field) {
            $value = $this->filters[$field['name']] ?? null;

            if (blank($value)) {
                continue;
            }

            if (isset($field['options'])) {
                $match = collect($field['options'])->firstWhere('value', $value);
                $value = $match['label'] ?? $value;
            }

            $parts[] = "{$field['label']}: {$value}";
        }

        return $parts === [] ? 'All records' : implode(' · ', $parts);
    }

    /**
     * District and Club filter fields, limited to what the signed-in officer may see.
     *
     * @return list<Filter>
     */
    protected function orgFilterFields(): array
    {
        return [
            ['name' => 'district_id', 'label' => 'District', 'type' => 'select', 'options' => ReportOptions::districts()],
            ['name' => 'chapter_id', 'label' => 'Club', 'type' => 'select', 'options' => ReportOptions::chapters()],
        ];
    }

    /**
     * Apply the District and Club filters to a query that has a club (chapter) id column.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function applyOrgFilters(Builder $query, string $chapterColumn = 'chapter_id'): Builder
    {
        return $query
            ->when($this->filter('chapter_id'), fn (Builder $query, mixed $id) => $query->where($chapterColumn, $id))
            ->when($this->filter('district_id'), fn (Builder $query, mixed $id) => $query->whereIn(
                $chapterColumn,
                fn ($chapters) => $chapters->select('id')->from('chapters')->where('district_id', $id),
            ));
    }

    protected function filter(string $key): mixed
    {
        $value = $this->filters[$key] ?? null;

        return blank($value) ? null : $value;
    }
}
