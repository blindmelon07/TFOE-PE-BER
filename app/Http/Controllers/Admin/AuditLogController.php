<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Reports\AuditLogReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $report = new AuditLogReport(array_filter($request->only(['search', 'user_id', 'event', 'auditable_type', 'from', 'to'])));

        $logs = $report->query()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'created_at' => $log->created_at->toIso8601String(),
                'user' => $log->user?->name,
                'event' => $log->event,
                'subject_type' => $log->auditable_type ? class_basename($log->auditable_type) : null,
                'subject_id' => $log->auditable_id,
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'url' => $log->url,
            ]);

        return Inertia::render('audit-logs/index', [
            'logs' => $logs,
            'filters' => (object) $report->filters(),
            'filterFields' => $report->filterFields(),
        ]);
    }
}
