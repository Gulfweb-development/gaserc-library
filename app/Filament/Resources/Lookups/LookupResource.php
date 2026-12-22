<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\BaseResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Shared single-page CRUD for the correspondence lookup tables (name + notes). */
abstract class LookupResource extends BaseResource
{
    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Correspondence Settings');
    }

    /** @return array<int, Component> */
    protected static function extraFields(): array
    {
        return [];
    }

    /** @return array<int, Column> */
    protected static function extraColumns(): array
    {
        return [];
    }

    /** Rows still referenced can't be deleted (foreign keys restrict it). */
    protected static function inUse(Model $record): bool
    {
        return $record->correspondences()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(500),
            ...static::extraFields(),
            Textarea::make('notes')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                ...static::extraColumns(),
                TextColumn::make('correspondences_count')->counts('correspondences')->label('Correspondences')->sortable(),
                TextColumn::make('notes')->limit(60)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Model $record) => static::inUse($record)),
            ])
            ->headerActions([CreateAction::make()]);
    }
}
