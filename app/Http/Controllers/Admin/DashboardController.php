<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Services\CelebrationFinder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CelebrationFinder $celebrations): Response
    {
        $canSeeFinance = $request->user()?->can('payments.view') ?? false;

        return Inertia::render('dashboard', [
            'stats' => [
                'active_members' => Member::query()->where('status', MemberStatus::Active)->count(),
                'total_members' => Member::query()->count(),
                'collections_this_month' => $canSeeFinance ? (int) Payment::query()
                    ->where('status', PaymentStatus::Paid)
                    ->where('paid_at', '>=', now()->startOfMonth())
                    ->sum('amount') : null,
                'outstanding_total' => $canSeeFinance ? (int) Billing::query()
                    ->whereIn('status', BillingStatus::outstanding())
                    ->sum(DB::raw('amount - amount_paid')) : null,
                'overdue_members' => Member::query()->whereHas('billings', fn ($query) => $query->overdue())->count(),
                'pending_online' => $canSeeFinance ? Payment::query()->where('status', PaymentStatus::Pending)->count() : null,
            ],
            'monthlyCollections' => $canSeeFinance ? Inertia::defer(fn (): array => $this->monthlyCollections()) : [],
            'recentPayments' => $canSeeFinance ? Payment::query()
                ->with('member:id,member_no,first_name,last_name,middle_name,suffix')
                ->where('status', PaymentStatus::Paid)
                ->latest('paid_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get() : [],
            'celebrations' => ($request->user()?->can('members.view') ?? false)
                ? array_slice($celebrations->between(CarbonImmutable::today(), CarbonImmutable::today()->addDays(30)), 0, 8)
                : [],
            'announcements' => Announcement::query()
                ->with(['chapter:id,name', 'district:id,name'])
                ->current()
                ->forDisplay()
                ->limit(5)
                ->get(['id', 'level', 'chapter_id', 'district_id', 'title', 'body', 'is_pinned', 'publish_at']),
            'recentActivity' => ($request->user()?->can('audit.view') ?? false) ? AuditLog::query()
                ->with('user:id,name')
                ->latest()
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'user_id', 'event', 'description', 'created_at']) : [],
        ]);
    }

    /**
     * Paid totals for the last 12 months, oldest first.
     *
     * @return list<array{month: string, label: string, total: int}>
     */
    private function monthlyCollections(): array
    {
        $start = now()->subMonths(11)->startOfMonth();

        $totals = Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Payment $payment): string => $payment->paid_at?->format('Y-m') ?? '')
            ->map(fn ($payments): int => (int) $payments->sum('amount'));

        $months = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonths($i);
            $months[] = [
                'month' => $month->format('Y-m'),
                'label' => $month->format('M'),
                'total' => $totals[$month->format('Y-m')] ?? 0,
            ];
        }

        return $months;
    }
}
