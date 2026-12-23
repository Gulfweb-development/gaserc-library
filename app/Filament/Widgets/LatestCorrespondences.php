<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestCorrespondences extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return CorrespondenceResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest letters'))
            ->query(fn () => CorrespondenceResource::getEloquentQuery()->with('messageType')->withCount('attachments')->latest('id')->limit(8))
            ->paginated(false)
            ->headerActions([
                Action::make('viewAll')->label(__('View all'))->url(CorrespondenceResource::getUrl()),
            ])
            ->recordUrl(fn (Correspondence $record) => CorrespondenceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('message_date')->date(),
                TextColumn::make('code'),
                TextColumn::make('subject')->state(fn (Correspondence $record) => $record->localized('subject'))->limit(60),
                TextColumn::make('messageType.label')->label('Direction')->badge(),
                TextColumn::make('attachments_count')->label('Attachments')->numeric(),
            ]);
    }
}
