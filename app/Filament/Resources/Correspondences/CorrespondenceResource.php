<?php

namespace App\Filament\Resources\Correspondences;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Correspondences\Pages\CreateCorrespondence;
use App\Filament\Resources\Correspondences\Pages\EditCorrespondence;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Filament\Resources\Correspondences\Pages\ViewCorrespondence;
use App\Filament\Resources\Correspondences\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\Correspondences\Schemas\CorrespondenceForm;
use App\Filament\Resources\Correspondences\Schemas\CorrespondenceInfolist;
use App\Filament\Resources\Correspondences\Tables\CorrespondencesTable;
use App\Models\Correspondence;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CorrespondenceResource extends BaseResource
{
    protected static ?string $model = Correspondence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 1;

    /** Lists, global search and record lookups only ever see letters within the admin's limits. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Filament::auth()->user());
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'subject', 'subject_en', 'barcode'];
    }

    public static function form(Schema $schema): Schema
    {
        return CorrespondenceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CorrespondenceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CorrespondencesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [AttachmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorrespondences::route('/'),
            'create' => CreateCorrespondence::route('/create'),
            'view' => ViewCorrespondence::route('/{record}'),
            'edit' => EditCorrespondence::route('/{record}/edit'),
        ];
    }
}
