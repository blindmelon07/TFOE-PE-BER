<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentStatus;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends PortalController
{
    public function __invoke(Request $request): Response
    {
        $member = $this->member($request)->load('chapter:id,name');
        $announcements = Announcement::liveFor($member)->limit(3)->get();
        AnnouncementRead::record($member, $announcements);

        return Inertia::render('portal/dashboard', [
            'member' => $member,
            'balance' => $member->outstandingBalance(),
            'goodStanding' => $member->isInGoodStanding(),
            'announcements' => $announcements,
            'delinquentBalance' => $member->delinquentBalance(),
            'graceDays' => (int) Setting::get('good_standing_grace_days'),
            'dueBillings' => $member->billings()->outstanding()->orderBy('due_date')->orderBy('id')->limit(5)->get(),
            'recentPayments' => $member->payments()->where('status', PaymentStatus::Paid)->latest('paid_at')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
