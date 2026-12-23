<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageGeneralCategories;
use App\Models\GeneralCategory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class GeneralCategoryResource extends LookupResource
{
    protected static ?string $model = GeneralCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getPages(): array
    {
        return ['index' => ManageGeneralCategories::route('/')];
    }
}
