<?php

namespace App\Services\Documents;

use App\Enums\Gender;
use App\Models\LetterOfIntent;
use App\Models\Member;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\ListItem;

/**
 * Prints a Letter of Intent (TFOE(PE) Form 2) on the district letterhead, as a PDF or a Word document.
 *
 * @phpstan-type Signatory array{name: string|null, lines: list<string>}
 * @phpstan-type Content array{
 *     district: string,
 *     date: string,
 *     for: Signatory,
 *     thru: list<Signatory>,
 *     salutation: string,
 *     blocks: list<array{type: 'paragraph', text: string}|array{type: 'list', items: list<string>}>,
 *     signer: Signatory,
 *     endorsedBy: Signatory,
 *     notedBy: Signatory,
 *     approvedBy: Signatory,
 * }
 */
class LetterOfIntentDocument
{
    /**
     * Folio (8.5 x 13 in) in points, the paper the letters are printed on.
     */
    private const array PAPER = [0, 0, 612, 936];

    public function pdf(LetterOfIntent $letter): DomPdf
    {
        return Pdf::loadView('pdf.letter-of-intent', [
            'content' => $this->content($letter),
            'flag' => $this->dataUri(public_path('images/ph-flag.png')),
            'logo' => $this->dataUri(Setting::logoFilePath()),
        ])->setPaper(self::PAPER);
    }

    /**
     * Save the letter as a Word document and return the file path.
     */
    public function word(LetterOfIntent $letter): string
    {
        $content = $this->content($letter);
        $word = new PhpWord;
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(11);

        $section = $word->addSection([
            'pageSizeW' => 12240,
            'pageSizeH' => 18720,
            'marginTop' => 720,
            'marginBottom' => 1080,
            'marginLeft' => 1440,
            'marginRight' => 1080,
        ]);
        $this->wordLetterhead($section, $content['district']);

        $section->addText('TFOE(PE) Form 2', ['size' => 8, 'italic' => true], ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $section->addText($content['date'], ['bold' => true], ['spaceAfter' => 200]);

        $addressee = $section->addTable(['cellMargin' => 0]);
        $this->wordAddressee($addressee, 'FOR', $content['for']);

        foreach ($content['thru'] as $index => $signatory) {
            $this->wordAddressee($addressee, $index === 0 ? 'THRU' : '', $signatory);
        }

        $section->addText('SUBJECT:     LETTER OF INTENT', ['bold' => true], ['spaceBefore' => 120, 'spaceAfter' => 200, 'borderBottomSize' => 6]);
        $section->addText($content['salutation'], [], ['spaceAfter' => 160]);

        foreach ($content['blocks'] as $block) {
            if ($block['type'] === 'list') {
                foreach ($block['items'] as $item) {
                    $section->addListItem($item, 0, [], ['listType' => ListItem::TYPE_NUMBER], ['spaceAfter' => 0]);
                }
                $section->addTextBreak();

                continue;
            }

            $section->addText($block['text'], [], ['alignment' => Jc::BOTH, 'spaceAfter' => 160]);
        }

        $section->addText('Fraternally yours,', [], ['spaceBefore' => 120, 'spaceAfter' => 480]);
        $this->wordSignatory($section, $content['signer'], Jc::START);

        $signatures = $section->addTable();
        $signatures->addRow();
        $endorsed = $signatures->addCell(4800);
        $endorsed->addText('Endorsed by:', [], ['spaceBefore' => 360, 'spaceAfter' => 480]);
        $this->wordSignatory($endorsed, $content['endorsedBy'], Jc::CENTER);
        $noted = $signatures->addCell(4800);
        $noted->addText('Noted by:', [], ['spaceBefore' => 360, 'spaceAfter' => 480]);
        $this->wordSignatory($noted, $content['notedBy'], Jc::CENTER);

        $section->addText('Approved by:', [], ['alignment' => Jc::CENTER, 'spaceBefore' => 360, 'spaceAfter' => 480, 'keepNext' => true]);
        $this->wordSignatory($section, $content['approvedBy'], Jc::CENTER);

        $path = tempnam(sys_get_temp_dir(), 'loi');
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }

    /**
     * The letter's wording and names, shared by the PDF and the Word document.
     *
     * @return Content
     */
    public function content(LetterOfIntent $letter): array
    {
        $letter->loadMissing(['applicants', 'chapter.district', 'district']);
        $settings = Setting::publicValues();
        $year = $letter->letter_date->year;
        $district = $letter->letterheadDistrict();
        $region = trim((string) preg_replace('/^TFOE\s*\(PE\)\s*/i', '', (string) ($settings['org_name'] ?? '')));
        $applicants = $letter->applicants->map(fn (Member $member): string => ($member->gender === Gender::Female ? 'Lady Applicant ' : 'Applicant ').mb_strtoupper($member->full_name))->values()->all();

        $replacements = [
            '{district}' => $district->name ?? 'District',
            '{region}' => $region,
            '{event_date}' => $letter->event_date?->format('F j, Y, l') ?? '[date]',
            '{event_time}' => $letter->event_time ? date('g:i A', (int) strtotime($letter->event_time)) : '[time]',
            '{venue}' => $letter->venue ?: '[venue]',
            '{applicant_count}' => (string) count($applicants),
        ];

        $blocks = [];

        foreach (preg_split('/\R{2,}/', trim($letter->body)) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '{applicants}') {
                if ($applicants !== []) {
                    $blocks[] = ['type' => 'list', 'items' => $applicants];
                }

                continue;
            }

            $blocks[] = ['type' => 'paragraph', 'text' => strtr((string) preg_replace('/\s*\R\s*/', ' ', $paragraph), $replacements)];
        }

        return [
            'district' => mb_strtoupper($district->name ?? ''),
            'date' => $letter->letter_date->format('F j, Y'),
            'for' => $this->signatory($settings['national_president_name'] ?? null, ["National President, TFOE (PE), EY {$year}"]),
            'thru' => [
                $this->signatory($settings['secretary_general_name'] ?? null, ["Secretary General, TFOE (PE), EY {$year}"]),
                $this->signatory($settings['peil_director_name'] ?? null, ["PEIL Executive Director, TFOE (PE), EY {$year}"]),
            ],
            'salutation' => $letter->salutation,
            'blocks' => $blocks,
            'signer' => $this->signatory($district?->governor_name, ["District Governor, EY {$year}"]),
            'endorsedBy' => $this->signatory($settings['president_name'] ?? null, ["Regional Governor, EY {$year}", $region]),
            'notedBy' => $this->signatory($settings['peil_director_name'] ?? null, ['PEIL Executive Director', "TFOE (PE), EY {$year}"]),
            'approvedBy' => $this->signatory($settings['national_president_name'] ?? null, ["National President, TFOE (PE), EY {$year}"]),
        ];
    }

    /**
     * @param  list<string>  $lines
     * @return Signatory
     */
    private function signatory(?string $name, array $lines): array
    {
        return ['name' => filled($name) ? 'Eagle '.mb_strtoupper($name) : null, 'lines' => $lines];
    }

    private function wordLetterhead(Section $section, string $district): void
    {
        $header = $section->addHeader();
        $table = $header->addTable();
        $table->addRow();

        $flag = public_path('images/ph-flag.png');
        $flagCell = $table->addCell(1800);

        if (is_file($flag)) {
            $flagCell->addImage($flag, ['width' => 70, 'height' => 50]);
        }

        $text = $table->addCell(6400);
        $center = ['alignment' => Jc::CENTER, 'spaceAfter' => 0];
        $text->addText('THE FRATERNAL ORDER OF EAGLES', ['bold' => true, 'size' => 12], $center);
        $text->addText('(Philippine Eagles)', ['bold' => true, 'size' => 10], $center);
        $text->addText('First Philippine-Born Fraternal Socio-Civic Organization', ['bold' => true, 'size' => 9], $center);
        $text->addText('"Service Through Strong Brotherhood"', ['italic' => true, 'bold' => true, 'size' => 9, 'color' => 'CC0000'], $center);
        $text->addText('Quezon City, Philippines', ['size' => 9], $center);

        $logo = Setting::logoFilePath();
        $logoCell = $table->addCell(1800);

        if ($logo !== null) {
            $logoCell->addImage($logo, ['width' => 60, 'height' => 60, 'alignment' => Jc::END]);
        }

        $header->addText($district, ['bold' => true, 'size' => 16, 'color' => '4472C4'], ['alignment' => Jc::CENTER, 'spaceBefore' => 80, 'borderBottomSize' => 6]);
    }

    /**
     * @param  Signatory  $signatory
     */
    private function wordAddressee(Table $table, string $label, array $signatory): void
    {
        $table->addRow();
        $table->addCell(1100)->addText($label === '' ? '' : "{$label}:", ['bold' => true], ['spaceAfter' => 0]);
        $cell = $table->addCell(8000);
        $cell->addText($signatory['name'] ?? '______________________________', ['bold' => true], ['spaceAfter' => 0]);

        foreach ($signatory['lines'] as $line) {
            $cell->addText($line, [], ['spaceAfter' => 160]);
        }
    }

    /**
     * @param  Signatory  $signatory
     */
    private function wordSignatory(Section|Cell $container, array $signatory, string $alignment): void
    {
        $container->addText($signatory['name'] ?? '______________________________', ['bold' => true], ['alignment' => $alignment, 'spaceAfter' => 0, 'keepNext' => true]);

        foreach ($signatory['lines'] as $line) {
            $container->addText($line, [], ['alignment' => $alignment, 'spaceAfter' => 0]);
        }
    }

    private function dataUri(?string $path): ?string
    {
        if (blank($path) || ! is_file($path)) {
            return null;
        }

        return 'data:'.(mime_content_type($path) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($path));
    }
}
