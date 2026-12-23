<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageAdministrativeCategories;
use App\Models\AdministrativeCategory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class AdministrativeCategoryResource extends LookupResource
{
    protected static ?string $model = AdministrativeCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function getPages(): array
    {
        return ['index' => ManageAdministrativeCategories::route('/')];
    }
}
