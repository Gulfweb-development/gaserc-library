<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageUnits;
use App\Models\Unit;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class UnitResource extends LookupResource
{
    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function getPages(): array
    {
        return ['index' => ManageUnits::route('/')];
    }
}
