<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billings:generate-recurring')->dailyAt('01:00')->withoutOverlapping()->onOneServer();

Schedule::command('announcements:send-emails')->everyFiveMinutes()->withoutOverlapping()->onOneServer();

Schedule::command('billings:send-reminders')->weeklyOn(1, '08:00')->withoutOverlapping()->onOneServer();
