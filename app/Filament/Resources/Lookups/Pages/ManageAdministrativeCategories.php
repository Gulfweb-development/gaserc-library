<?php

namespace App\Filament\Resources\Lookups\Pages;

use App\Filament\Resources\Lookups\AdministrativeCategoryResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAdministrativeCategories extends ManageRecords
{
    protected static string $resource = AdministrativeCategoryResource::class;
}
