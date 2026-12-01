<?php

namespace App\Reports;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReportRegistry
{
    /**
     * @var array<string, class-string<Report>>
     */
    public const array REPORTS = [
        'masterlist' => MemberMasterlistReport::class,
        'membership-forms' => MembershipFormsReport::class,
        'id-renewal-forms' => IdRenewalFormsReport::class,
        'application-forms' => ApplicationFormsReport::class,
        'growth' => MembershipGrowthReport::class,
        'collections' => CollectionsReport::class,
        'collections-summary' => CollectionsSummaryReport::class,
        'aging' => AgingReport::class,
        'remittance-status' => RemittanceStatusReport::class,
        'statement' => StatementOfAccountReport::class,
        'officers' => OfficersRosterReport::class,
        'attendance' => AttendanceReport::class,
        'audit-log' => AuditLogReport::class,
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function make(string $key, array $filters = []): Report
    {
        $class = self::REPORTS[$key] ?? throw new NotFoundHttpException;

        return new $class($filters);
    }

    public static function canView(User $user, string $key, Report $report): bool
    {
        if ($key === 'audit-log') {
            return $user->can('audit.view');
        }

        return $user->can('reports.view') && (! $report->isFinancial() || $user->can('reports.financial'));
    }

    /**
     * Reports visible to the user, for the reports index.
     *
     * @return list<array{key: string, title: string, description: string, financial: bool}>
     */
    public static function available(User $user): array
    {
        $list = [];

        foreach (array_keys(self::REPORTS) as $key) {
            $report = self::make($key);

            if (self::canView($user, $key, $report)) {
                $list[] = [
                    'key' => $key,
                    'title' => $report->title(),
                    'description' => $report->description(),
                    'financial' => $report->isFinancial(),
                ];
            }
        }

        return $list;
    }
}
