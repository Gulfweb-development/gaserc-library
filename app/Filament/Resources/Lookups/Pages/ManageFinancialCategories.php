<?php

namespace App\Filament\Resources\Lookups\Pages;

use App\Filament\Resources\Lookups\FinancialCategoryResource;
use Filament\Resources\Pages\ManageRecords;

class ManageFinancialCategories extends ManageRecords
{
    protected static string $resource = FinancialCategoryResource::class;
}
