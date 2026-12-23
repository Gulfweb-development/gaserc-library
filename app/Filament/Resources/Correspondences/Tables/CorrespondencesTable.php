<?php

namespace App\Filament\Resources\Correspondences\Tables;

use App\Filament\Tables\TableExport;
use App\Models\CorrespondenceAttachment;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CorrespondencesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['messageType', 'generalCategory', 'country', 'schoolYear', 'attachments:id,correspondence_id,name,name_en,file_status']))
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('subject')->label('Subject (ar)')->searchable()->limit(40)->tooltip(fn ($record) => $record->subject),
                TextColumn::make('subject_en')->label('Subject (en)')->searchable()->limit(40)->tooltip(fn ($record) => $record->subject_en)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('messageType.label')->label('Direction')->badge(),
                TextColumn::make('message_date')->date()->sortable(),
                TextColumn::make('side')->label('Sender / recipient (ar)')->searchable()->limit(40)->toggleable(),
                TextColumn::make('side_en')->label('Sender / recipient (en)')->searchable()->limit(40)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('generalCategory.label')->label('General category')->toggleable(),
                TextColumn::make('country.label')->label('Country / party')->toggleable(),
                TextColumn::make('schoolYear.label')->label('School year')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('barcode')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('attachments_count')->counts('attachments')->label('Files')->sortable()
                    ->icon(fn ($state) => $state ? 'heroicon-o-arrow-down-tray' : null)
                    ->color(fn ($state) => $state ? 'primary' : null)
                    ->tooltip(fn ($state) => $state > 1 ? 'Download all as ZIP' : ($state ? 'Download' : null))
                    ->url(fn ($record) => match (true) {
                        $record->attachments_count > 1 => route('attachments.zip', $record),
                        $record->attachments_count === 1 => route('attachments.file', ['attachment' => $record->attachments->first()->id, 'download' => 1]),
                        default => null,
                    }),
            ])
            ->defaultSort('message_date', 'desc')
            ->filters([
                SelectFilter::make('message_type_id')->relationship('messageType', 'name')->label('Direction'),
                SelectFilter::make('general_category_id')->relationship('generalCategory', 'name')->label('General category')->searchable()->preload(),
                SelectFilter::make('correspondence_country_id')->relationship('country', 'name')->label('Country / party')->searchable()->preload(),
                SelectFilter::make('financial_category_id')->relationship('financialCategory', 'name')->label('Financial category')->preload(),
                SelectFilter::make('administrative_category_id')->relationship('administrativeCategory', 'name')->label('Administrative category')->preload(),
                SelectFilter::make('school_year_id')->relationship('schoolYear', 'name')->label('School year'),
                SelectFilter::make('program_id')->relationship('program', 'name')->label('Program')->searchable()->preload(),
                SelectFilter::make('units')->relationship('units', 'name')->label('Unit')->multiple()->preload(),
                TernaryFilter::make('missing_files')
                    ->label('Missing files')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('attachments', fn ($a) => $a->where('file_status', '!=', CorrespondenceAttachment::STATUS_OK)),
                        false: fn (Builder $q) => $q->whereDoesntHave('attachments', fn ($a) => $a->where('file_status', '!=', CorrespondenceAttachment::STATUS_OK)),
                    ),
                // Last and full width so From/Until sit side by side instead of leaving gaps in the grid.
                Filter::make('message_date')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q, $date) => $q->whereDate('message_date', '>=', $date))
                        ->when($data['until'], fn ($q, $date) => $q->whereDate('message_date', '<=', $date))),
            ])
            ->filtersFormColumns(3)
            ->filtersFormWidth(Width::FourExtraLarge)
            // Exports add a "File n" column per attachment: its name, linked to its download (missing files get no link).
            ->toolbarActions([TableExport::make(fn ($record) => $record->attachments->map(fn (CorrespondenceAttachment $a) => [
                ($a->localized('name') ?: '#'.$a->id).($a->file_status === CorrespondenceAttachment::STATUS_OK ? '' : ' ('.__('File missing').')'),
                $a->file_status === CorrespondenceAttachment::STATUS_OK ? route('attachments.file', ['attachment' => $a->id, 'download' => 1]) : null,
            ])->all())])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
