<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Reports\HasCustomPdf;
use App\Reports\HasCustomSpreadsheet;
use App\Reports\Report;
use App\Reports\ReportRegistry;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('reports/index', [
            'reports' => ReportRegistry::available($user),
        ]);
    }

    public function show(Request $request, string $report): Response
    {
        $instance = $this->resolve($request, $report);

        return Inertia::render('reports/show', [
            'reportKey' => $report,
            'title' => $instance->title(),
            'description' => $instance->description(),
            'columns' => $instance->columns(),
            'filterFields' => $instance->filterFields(),
            'filters' => (object) $instance->filters(),
            'ready' => $instance->isReady(),
            'formats' => $instance->exportFormats(),
            'summary' => $instance->summary(),
            'rows' => $instance->paginate(25),
        ]);
    }

    public function export(Request $request, string $report, string $format, AuditLogger $audit): BinaryFileResponse|HttpResponse
    {
        $instance = $this->resolve($request, $report);

        abort_unless($instance->isReady(), 422, 'Required filters are missing.');
        abort_unless(in_array($format, $instance->exportFormats(), true), 404);

        $filename = str($instance->title())->slug().'-'.now()->format('Ymd-His');

        $audit->log('report_exported', null, "{$instance->title()} exported as ".strtoupper($format).' ('.$instance->filterSummary().')');

        /** @var User $user */
        $user = $request->user();

        if ($format === 'pdf' && $instance instanceof HasCustomPdf) {
            return $instance->toPdf(['settings' => Setting::publicValues(), 'user' => $user])->download("{$filename}.pdf");
        }

        if ($format === 'xlsx' && $instance instanceof HasCustomSpreadsheet) {
            $path = tempnam(sys_get_temp_dir(), 'report');
            (new Xlsx($instance->toSpreadsheet()))->save($path);

            return response()->download($path, "{$filename}.xlsx")->deleteFileAfterSend();
        }

        if ($format === 'pdf') {
            $wide = count($instance->columns()) > 6;

            return Pdf::loadView('pdf.report', [
                'report' => $instance,
                'rows' => $instance->rows(),
                'summary' => $instance->summary(),
                'settings' => Setting::publicValues(),
                'generatedBy' => $request->user()?->name,
            ])->setPaper('a4', $wide ? 'landscape' : 'portrait')->download("{$filename}.pdf");
        }

        return Excel::download(
            new ReportExport($instance),
            "{$filename}.{$format}",
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX,
        );
    }

    private function resolve(Request $request, string $key): Report
    {
        /** @var User $user */
        $user = $request->user();

        $fields = array_column(ReportRegistry::make($key)->filterFields(), 'name');
        $report = ReportRegistry::make($key, array_filter($request->only($fields), fn (mixed $value): bool => filled($value)));

        abort_unless(ReportRegistry::canView($user, $key, $report), 403);

        return $report;
    }
}
