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
 * Shared hosting has no Supervisor, so the scheduler starts a short-lived worker every minute. It sends queued emails
 * (receipts, reminders, announcements, set-password links), exits once the queue is empty or after 55 seconds, and
 * picks up delayed retries on a later run.
 */
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
