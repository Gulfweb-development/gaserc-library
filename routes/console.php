<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('queue:work --stop-when-empty')
    ->everyMinute()
    ->withoutOverlapping();

// Log cleanup, hourly: deletes log files older than LOG_DAILY_DAYS and trims any file over the
// log viewer's size limit (the viewer skips such files, so they would otherwise vanish from the page).
Schedule::command('log:cleanup')
    ->hourly()
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('filament-log-viewer.auto_cleanup_enabled'))
    ->onFailure(fn () => logger()->error('Log cleanup failed'));

// Activity log (audit trail) cleanup: deletes records older than
// activitylog.delete_records_older_than_days (Spatie's default: 365).
Schedule::command('activitylog:clean --force')
    ->daily()
    ->onFailure(fn () => logger()->error('Activity log cleanup failed'));
