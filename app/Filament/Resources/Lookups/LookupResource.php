<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Tables\TableExport;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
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

    /** @return array<int, BaseFilter> */
    protected static function extraFilters(): array
    {
        return [];
    }

    /** The Correspondences list filter showing this lookup's letters (filter names follow the foreign key). */
    protected static function correspondenceFilter(Model $record): array
    {
        return [Str::snake(class_basename(static::getModel())).'_id' => ['value' => $record->getKey()]];
    }

    /** Rows still referenced can't be deleted (foreign keys restrict it). */
    protected static function inUse(Model $record): bool
    {
        return $record->correspondences()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        // Arabic and English side by side. English is optional: the English UI falls back to Arabic.
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Name (ar)')->required()->maxLength(500),
            TextInput::make('name_en')->label('Name (en)')->maxLength(500),
            Textarea::make('notes')->label('Description (ar)')->rows(3),
            Textarea::make('notes_en')->label('Description (en)')->rows(3),
            ...static::extraFields(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name (ar)')->searchable()->sortable(),
                TextColumn::make('name_en')->label('Name (en)')->searchable()->sortable()->placeholder('—'),
                ...static::extraColumns(),
                TextColumn::make('correspondences_count')->counts('correspondences')->label('Correspondences')->sortable()
                    ->url(fn (Model $record) => $record->correspondences_count
                        ? CorrespondenceResource::getUrl('index', ['filters' => static::correspondenceFilter($record)])
                        : null)
                    ->color(fn (Model $record) => $record->correspondences_count ? 'primary' : null),
                TextColumn::make('notes')->label('Description (ar)')->limit(60)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes_en')->label('Description (en)')->limit(60)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('in_use')
                    ->label('In use')
                    ->queries(
                        true: fn (Builder $query) => $query->has('correspondences'),
                        false: fn (Builder $query) => $query->doesntHave('correspondences'),
                    ),
                TernaryFilter::make('has_english')
                    ->label('English name')
                    ->nullable()
                    ->attribute('name_en'),
                ...static::extraFilters(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Model $record) => static::inUse($record)),
            ])
            ->headerActions([CreateAction::make()])
            ->toolbarActions([TableExport::make()]);
    }
}
