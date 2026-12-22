<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManagePrograms;
use App\Models\Program;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProgramResource extends LookupResource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static function extraFields(): array
    {
        return [
            Select::make('school_year_id')->relationship('schoolYear', 'name')->required()->preload(),
            TextInput::make('code')->maxLength(50),
        ];
    }

    protected static function extraColumns(): array
    {
        return [
            TextColumn::make('code')->searchable()->toggleable(),
            TextColumn::make('schoolYear.name')->label('School year')->sortable(),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->filters([
            SelectFilter::make('school_year_id')->relationship('schoolYear', 'name')->label('School year'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePrograms::route('/')];
    }
}
