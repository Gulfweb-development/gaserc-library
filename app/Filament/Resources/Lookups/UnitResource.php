<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageUnits;
use App\Models\Unit;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class UnitResource extends LookupResource
{
    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    // Units link through a pivot, so the letters list filters them with a multi-select.
    protected static function correspondenceFilter(Model $record): array
    {
        return ['units' => ['values' => [$record->getKey()]]];
    }

    public static function getPages(): array
    {
        return ['index' => ManageUnits::route('/')];
    }
}
