<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->storage = storage_path('framework/testing/log-cleanup');
    File::ensureDirectoryExists($this->storage.'/logs');
    app()->useStoragePath($this->storage);
    config(['logging.channels.daily.days' => 15, 'filament-log-viewer.max_log_file_size' => 1]);
});

afterEach(fn () => File::deleteDirectory($this->storage));

it('deletes log files older than the retention days and keeps recent ones', function () {
    $old = $this->storage.'/logs/laravel-old.log';
    $recent = $this->storage.'/logs/laravel-recent.log';
    File::put($old, "[2026-01-01 00:00:00] local.INFO: old\n");
    File::put($recent, "[2026-01-01 00:00:00] local.INFO: recent\n");
    touch($old, now()->subDays(16)->getTimestamp());
    touch($recent, now()->subDays(14)->getTimestamp());

    $this->artisan('log:cleanup')->assertSuccessful();

    expect(File::exists($old))->toBeFalse()
        ->and(File::exists($recent))->toBeTrue();
});

it('trims a recent file over the size limit down to the newest entries', function () {
    config(['filament-log-viewer.max_log_entries_to_keep' => 2]);
    $file = $this->storage.'/logs/laravel-today.log';
    File::put($file, collect(range(1, 100))
        ->map(fn ($i) => "[2026-01-01 00:00:00] local.INFO: entry {$i} ".str_repeat('x', 20)."\n")
        ->implode(''));

    $this->artisan('log:cleanup')->assertSuccessful();

    expect(File::get($file))->toContain('entry 100')->toContain('entry 99')->not->toContain('entry 98 ');
});
