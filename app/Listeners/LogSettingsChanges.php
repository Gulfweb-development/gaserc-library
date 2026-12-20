<?php

namespace App\Listeners;

use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Settings are saved with a bulk upsert, so no model events fire; log them from the settings event instead.
 * Discovered automatically by Laravel from the handle() type hint.
 */
class LogSettingsChanges
{
    public function handle(SavingSettings $event): void
    {
        $old = $event->originalValues?->all() ?? [];
        $new = $event->properties->filter(fn ($value, string $name): bool => ($old[$name] ?? null) !== $value)->all();

        if ($new === []) {
            return;
        }

        $description = Str::headline($event->settings::group()).' settings Updated';

        if ($user = auth()->user()) {
            $description .= ' by '.Filament::getUserName($user);
        }

        activity()
            ->useLog('Settings')
            ->event('Updated')
            ->withProperties([
                'attributes' => $new,
                'old' => array_intersect_key($old, $new),
            ])
            ->log($description);
    }
}
