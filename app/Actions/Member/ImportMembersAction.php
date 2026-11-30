<?php

namespace App\Actions\Member;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Imports\MemberRowsImport;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Creates members from an uploaded spreadsheet. Each row stands alone: rows matching an existing member are skipped,
 * invalid rows fail, and the rest are saved.
 */
class ImportMembersAction
{
    public const int MAX_ROWS = 2000;

    public const string IMPORT_REASON = 'Imported from spreadsheet';

    public function __construct(private SaveMemberAction $save) {}

    /**
     * @return array{created: int, skipped: list<array{row: int, name: string, reason: string}>, failed: list<array{row: int, name: string, reason: string}>}
     *
     * @throws ImportFileException
     */
    public function handle(UploadedFile $file, User $importedBy): array
    {
        $rows = $this->readRows($file);
        $chapterIds = $importedBy->manageableChapterIds();
        $fixedChapterId = $chapterIds !== null && count($chapterIds) === 1 ? $chapterIds[0] : null;
        $chaptersByCode = Chapter::query()
            ->when($chapterIds !== null, fn ($query) => $query->whereIn('id', $chapterIds))
            ->get(['id', 'code'])
            ->mapWithKeys(fn (Chapter $chapter): array => [mb_strtolower($chapter->code) => $chapter->id]);

        $result = ['created' => 0, 'skipped' => [], 'failed' => []];
        $seenInFile = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $data = $this->mapRow($row);
            $clubCode = trim((string) ($row['club_code'] ?? ''));

            if ($clubCode === '' && collect($data)->except('status')->filter(fn (mixed $value): bool => filled($value))->isEmpty()) {
                continue;
            }

            $name = trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? ''));
            $data['chapter_id'] = $fixedChapterId ?? $chaptersByCode->get(mb_strtolower($clubCode));

            $validator = Validator::make($data, $this->rules(), [
                'chapter_id.required' => $clubCode === ''
                    ? 'The club code is missing.'
                    : "Club code {$clubCode} does not match a club you can import into.",
                'birthdate.date_format' => 'The birthdate is not a valid date. Use YYYY-MM-DD.',
                'initiated_at.date_format' => 'The date inducted is not a valid date. Use YYYY-MM-DD.',
            ], [
                'batch_name' => 'batch',
                'initiated_at' => 'date inducted',
            ]);

            if ($validator->fails()) {
                $result['failed'][] = ['row' => $rowNumber, 'name' => $name, 'reason' => $validator->errors()->first()];

                continue;
            }

            $duplicateReason = $this->duplicateReason($data, $seenInFile);

            if ($duplicateReason !== null) {
                $result['skipped'][] = ['row' => $rowNumber, 'name' => $name, 'reason' => $duplicateReason];

                continue;
            }

            $seenInFile[] = $data;
            $this->save->handle([...$data, 'status_reason' => self::IMPORT_REASON]);
            $result['created']++;
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ImportFileException
     */
    private function readRows(UploadedFile $file): array
    {
        try {
            $sheets = Excel::toArray(new MemberRowsImport, $file);
        } catch (Throwable) {
            throw new ImportFileException('The file could not be read. Upload the Excel template or a CSV file.');
        }

        $rows = array_values($sheets[0] ?? []);

        if ($rows === [] || ! array_key_exists('last_name', $rows[0])) {
            throw new ImportFileException('The file has no member rows, or its columns do not match the template.');
        }

        if (count($rows) > self::MAX_ROWS) {
            throw new ImportFileException('Import at most '.self::MAX_ROWS.' members per file.');
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row): array
    {
        $text = fn (string $key): ?string => blank($row[$key] ?? null) ? null : trim((string) $row[$key]);

        return [
            'member_no' => $text('member_no'),
            'first_name' => $text('first_name'),
            'middle_name' => $text('middle_name'),
            'last_name' => $text('last_name'),
            'suffix' => $text('suffix'),
            'alias' => $text('alias'),
            'batch_name' => $text('batch'),
            'birthdate' => $this->date($row['birthdate'] ?? null),
            'gender' => $this->enumValue(Gender::class, $text('gender')),
            'civil_status' => $this->enumValue(CivilStatus::class, $text('civil_status')),
            'address' => $text('address'),
            'mobile' => $this->mobile($text('mobile')),
            'email' => $text('email'),
            'initiated_at' => $this->date($row['date_inducted'] ?? null),
            'status' => $this->enumValue(MemberStatus::class, $text('status')) ?? MemberStatus::Active->value,
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function rules(): array
    {
        return [
            'member_no' => ['nullable', 'string', 'max:30'],
            'chapter_id' => ['required', 'integer'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'alias' => ['nullable', 'string', 'max:100'],
            'batch_name' => ['nullable', 'string', 'max:100'],
            'birthdate' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'civil_status' => ['nullable', Rule::enum(CivilStatus::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'initiated_at' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(MemberStatus::class)],
        ];
    }

    /**
     * Why the row is a duplicate of an existing member (in any club, archived included) or of an earlier row, if it is.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $seenInFile
     */
    private function duplicateReason(array $data, array $seenInFile): ?string
    {
        $existing = fn () => Member::query()->withoutGlobalScope(Member::JURISDICTION_SCOPE)->withTrashed();

        if (filled($data['member_no'])) {
            if ($existing()->where('member_no', $data['member_no'])->exists()) {
                return "Member no. {$data['member_no']} already exists.";
            }

            if (collect($seenInFile)->contains(fn (array $seen): bool => $seen['member_no'] === $data['member_no'])) {
                return "Member no. {$data['member_no']} appears earlier in this file.";
            }
        }

        if (filled($data['birthdate'])) {
            $matchesExisting = $existing()
                ->where('first_name', $data['first_name'])
                ->where('last_name', $data['last_name'])
                ->whereDate('birthdate', $data['birthdate'])
                ->exists();

            if ($matchesExisting) {
                return 'A member with the same name and birthdate already exists.';
            }

            $matchesEarlierRow = collect($seenInFile)->contains(
                fn (array $seen): bool => mb_strtolower($seen['first_name']) === mb_strtolower($data['first_name'])
                    && mb_strtolower($seen['last_name']) === mb_strtolower($data['last_name'])
                    && $seen['birthdate'] === $data['birthdate'],
            );

            if ($matchesEarlierRow) {
                return 'The same name and birthdate appear earlier in this file.';
            }
        }

        return null;
    }

    /**
     * Normalizes a spreadsheet date (Excel serial number or text) to Y-m-d. Unreadable text is returned as-is so
     * validation reports it.
     */
    private function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }

        try {
            return CarbonImmutable::parse(trim((string) $value))->toDateString();
        } catch (Throwable) {
            return trim((string) $value);
        }
    }

    /**
     * Restores the leading zero Excel drops from mobile numbers stored as numbers (9171234567 becomes 09171234567).
     */
    private function mobile(?string $value): ?string
    {
        return $value !== null && preg_match('/^9\d{9}$/', $value) === 1 ? '0'.$value : $value;
    }

    /**
     * Matches an enum value or label case-insensitively ("Male", "male"). Unknown text is returned as-is so
     * validation reports it.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    private function enumValue(string $enum, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = str_replace(' ', '_', mb_strtolower($value));

        foreach ($enum::cases() as $case) {
            if ($case->value === $normalized || mb_strtolower($case->label()) === mb_strtolower($value)) {
                return $case->value;
            }
        }

        return $value;
    }
}
