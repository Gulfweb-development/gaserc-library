<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageSchoolYears;
use App\Models\SchoolYear;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class SchoolYearResource extends LookupResource
{
    protected static ?string $model = SchoolYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static function inUse(Model $record): bool
    {
        return parent::inUse($record) || $record->programs()->exists();
    }

    public static function getPages(): array
    {
        return ['index' => ManageSchoolYears::route('/')];
    }
}
