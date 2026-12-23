<?php

namespace App\Filament\Resources\Correspondences\RelationManagers;

use App\Models\CorrespondenceAttachment;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'attachments';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            SpatieMediaLibraryFileUpload::make('file')
                ->collection('file')
                ->disk('local')
                ->visibility('private')
                ->preserveFilenames()
                ->maxSize(150 * 1024)
                ->required()
                ->columnSpanFull(),
            TextInput::make('name')
                ->label('File name (ar)')
                ->helperText(__('Leave empty to use the uploaded file name.'))
                ->maxLength(500),
            TextInput::make('name_en')
                ->label('File name (en)')
                ->maxLength(500),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->columns([
                TextColumn::make('name')
                    ->label('File name (ar)')
                    ->searchable()
                    ->url(fn (CorrespondenceAttachment $record) => $record->hasMedia('file') ? route('attachments.file', $record) : null)
                    ->openUrlInNewTab(),
                TextColumn::make('name_en')->label('File name (en)')->searchable()->placeholder('—'),
                TextColumn::make('file_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => __($state ?? 'pending'))
                    ->color(fn (?string $state) => match ($state) {
                        CorrespondenceAttachment::STATUS_OK => 'success',
                        CorrespondenceAttachment::STATUS_MISSING => 'danger',
                        CorrespondenceAttachment::STATUS_DAMAGED => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (?string $state) => self::statusLegend()[$state ?? 'pending'] ?? null),
                TextColumn::make('size')
                    ->state(fn (CorrespondenceAttachment $record) => $record->getFirstMedia('file')?->size)
                    ->formatStateUsing(fn ($state) => Number::fileSize($state))
                    ->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data) => ['name' => $data['name'] ?? ''] + $data)
                    ->after(fn (CorrespondenceAttachment $record) => $this->syncFromMedia($record)),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (CorrespondenceAttachment $record) => route('attachments.file', ['attachment' => $record, 'download' => 1]))
                    ->visible(fn (CorrespondenceAttachment $record) => $record->hasMedia('file')),
                EditAction::make()->after(fn (CorrespondenceAttachment $record) => $this->syncFromMedia($record)),
                DeleteAction::make(),
            ]);
    }

    /** @return array<string, string> status => what it means (badge tooltip) */
    private static function statusLegend(): array
    {
        return [
            CorrespondenceAttachment::STATUS_OK => __('file stored, can be opened'),
            CorrespondenceAttachment::STATUS_MISSING => __('file not found in the old system; upload it via Edit'),
            CorrespondenceAttachment::STATUS_DAMAGED => __('file could not be imported; upload it via Edit'),
            'pending' => __('file import has not run for this attachment yet'),
        ];
    }

    /** An uploaded file makes the attachment "ok"; a blank name takes the uploaded file's name. */
    private function syncFromMedia(CorrespondenceAttachment $record): void
    {
        $media = $record->refresh()->getFirstMedia('file');
        if (! $media) {
            return;
        }

        $record->update([
            'file_status' => CorrespondenceAttachment::STATUS_OK,
            'name' => $record->name ?: $media->file_name,
        ]);
    }
}
