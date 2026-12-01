<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billings:generate-recurring')->dailyAt('01:00')->withoutOverlapping()->onOneServer();

Schedule::command('announcements:send-emails')->everyFiveMinutes()->withoutOverlapping()->onOneServer();

Schedule::command('billings:send-reminders')->dailyAt('08:00')->withoutOverlapping()->onOneServer();

/*
 * Shared hosting has no Supervisor, so the scheduler starts a worker every minute that stays up for 55 seconds and
 * checks the queue every second. Queued emails (receipts, reminders, announcements, set-password and forgot-password
 * links) go out within about a second instead of waiting for the next minute. The overlap lock expires after
 * 2 minutes so a worker killed by the host cannot block new ones for the default 24 hours.
 */
Schedule::command('queue:work --sleep=1 --tries=3 --max-time=55')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->runInBackground();
