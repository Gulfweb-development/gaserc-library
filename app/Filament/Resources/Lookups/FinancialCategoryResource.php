<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageFinancialCategories;
use App\Models\FinancialCategory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class FinancialCategoryResource extends LookupResource
{
    protected static ?string $model = FinancialCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function getPages(): array
    {
        return ['index' => ManageFinancialCategories::route('/')];
    }
}
