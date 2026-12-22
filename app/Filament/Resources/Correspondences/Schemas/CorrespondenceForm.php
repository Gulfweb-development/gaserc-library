<?php

namespace App\Filament\Resources\Correspondences\Schemas;

use App\Models\Correspondence;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CorrespondenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Letter')->columns(2)->components([
                    TextInput::make('code')->required()->maxLength(100)->unique(ignoreRecord: true),
                    TextInput::make('barcode')->maxLength(100),
                    // Arabic and English side by side; English is optional (the English UI falls back to Arabic).
                    TextInput::make('subject')->label('Subject (ar)')->required()->maxLength(500),
                    TextInput::make('subject_en')->label('Subject (en)')->maxLength(500),
                    TextInput::make('side')->label('Sender / recipient (ar)')->maxLength(500),
                    TextInput::make('side_en')->label('Sender / recipient (en)')->maxLength(500),
                    Select::make('message_type_id')->relationship('messageType', 'name')->label('Direction')->required()->preload(),
                    DatePicker::make('message_date'),
                ]),
                Tab::make('Classification')->columns(2)->components([
                    Select::make('general_category_id')->relationship('generalCategory', 'name')->searchable()->preload(),
                    Select::make('correspondence_country_id')->relationship('country', 'name')->label('Country / party')->searchable()->preload(),
                    Select::make('financial_category_id')->relationship('financialCategory', 'name')->searchable()->preload(),
                    Select::make('administrative_category_id')->relationship('administrativeCategory', 'name')->searchable()->preload(),
                    Select::make('school_year_id')->relationship('schoolYear', 'name')->label('School year')->preload()->live(),
                    Select::make('program_id')
                        ->relationship('program', 'name', fn (Builder $query, Get $get) => $query->when($get('school_year_id'), fn ($q, $year) => $q->where('school_year_id', $year)))
                        ->searchable()->preload(),
                    Select::make('units')->relationship('units', 'name')->multiple()->preload()->columnSpanFull()
                        // A unit-limited admin starts with their own units, so a new letter stays visible to them.
                        ->default(fn () => Filament::auth()->user()?->accessibleUnits()->pluck('units.id')->all() ?? []),
                ]),
                Tab::make('Thread')->components([
                    Select::make('parent_id')
                        ->label('Reply to')
                        ->relationship('parent', 'code', fn (Builder $query, ?Correspondence $record) => $query
                            ->visibleTo(Filament::auth()->user())
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey())))
                        ->getOptionLabelFromRecordUsing(fn (Correspondence $record) => "{$record->code} — {$record->subject}")
                        ->searchable(['code', 'subject']),
                ]),
            ]),
        ]);
    }
}
