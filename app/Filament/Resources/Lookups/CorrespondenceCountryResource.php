<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageCorrespondenceCountries;
use App\Models\CorrespondenceCountry;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class CorrespondenceCountryResource extends LookupResource
{
    protected static ?string $model = CorrespondenceCountry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    public static function getPages(): array
    {
        return ['index' => ManageCorrespondenceCountries::route('/')];
    }
}
