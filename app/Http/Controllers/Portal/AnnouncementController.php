<?php

namespace App\Http\Controllers\Portal;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends PortalController
{
    public function index(Request $request): Response
    {
        $member = $this->member($request);
        $announcements = Announcement::liveFor($member)->get();

        AnnouncementRead::record($member, $announcements);

        return Inertia::render('portal/announcements', [
            'announcements' => $announcements,
        ]);
    }
}
