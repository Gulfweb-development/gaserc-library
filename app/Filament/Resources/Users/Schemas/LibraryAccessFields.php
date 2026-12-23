<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Unit;
use App\Models\User;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

/** One access level + download switch, shared by the user form and the Approve popup. */
class LibraryAccessFields
{
    public static function make(): array
    {
        $units = fn (Get $get): bool => $get('access') === User::ACCESS_UNITS;

        return [
            Radio::make('access')
                ->label('Access level')
                ->options([
                    User::ACCESS_PUBLIC => __('Public'),
                    User::ACCESS_FULL => __('Full'),
                    User::ACCESS_UNITS => __('Selected units'),
                ])
                ->descriptions([
                    User::ACCESS_PUBLIC => __('Public details only.'),
                    User::ACCESS_FULL => __('Full details of every letter.'),
                    User::ACCESS_UNITS => __('Full details for letters of the chosen units; public details for the rest.'),
                ])
                ->default(User::ACCESS_PUBLIC)
                ->required()
                ->live(),
            // Not a column: the user form saves it through saveRelationshipsUsing, the Approve popup through User::review().
            Select::make('unit_ids')
                ->label('Units')
                ->options(fn () => Unit::orderBy('name')->pluck('name', 'id'))
                ->multiple()
                ->searchable()
                ->preload()
                ->visible($units)
                ->required($units)
                ->afterStateHydrated(fn (Select $component, ?User $record) => $record && $component->state($record->accessibleUnits()->pluck('units.id')->all()))
                // Only runs while visible ("Selected units"); User::booted() clears units for other levels.
                ->saveRelationshipsUsing(fn (User $record, ?array $state) => $record->syncLibraryUnits($state ?? [])),
            Toggle::make('can_download')
                ->label('Can download files')
                ->visible(fn (Get $get): bool => $get('access') !== User::ACCESS_PUBLIC),
        ];
    }
}
