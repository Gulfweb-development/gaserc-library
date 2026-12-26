<?php

namespace App\Filament\Resources\Correspondences\Schemas;

use App\Models\Correspondence;
use App\Models\MessageType;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CorrespondenceForm
{
    // One page in sections (not tabs), so every field and validation error is visible at once.
    public static function configure(Schema $schema): Schema
    {
        $rtl = ['dir' => 'rtl'];
        $ltr = ['dir' => 'ltr'];

        return $schema->components([
            Section::make(__('Letter'))
                ->description(__('The details written on the letter. Fields marked * are required.'))
                ->icon('heroicon-o-envelope')->columns(['default' => 1, 'md' => 2, 'xl' => 4])->columnSpanFull()
                ->components([
                    TextInput::make('code')->required()->maxLength(100)->unique(ignoreRecord: true)
                        ->autofocus()->placeholder(__('e.g. 913')),
                    // Only two directions exist (outgoing / incoming): one click instead of opening a dropdown.
                    ToggleButtons::make('message_type_id')->label('Direction')->required()->inline()
                        ->options(fn () => MessageType::orderBy('id')->get()->mapWithKeys(fn (MessageType $type) => [$type->id => $type->localizedName()])),
                    DatePicker::make('message_date')->default(now())->native(false)->displayFormat('d/m/Y')->closeOnDateSelection(),
                    TextInput::make('barcode')->maxLength(100),
                    // Arabic and English side by side; English is optional (the English UI falls back to Arabic).
                    TextInput::make('subject')->label('Subject (ar)')->required()->maxLength(500)
                        ->extraInputAttributes($rtl)->columnSpan(['md' => 1, 'xl' => 2]),
                    TextInput::make('subject_en')->label('Subject (en)')->maxLength(500)
                        ->extraInputAttributes($ltr)->columnSpan(['md' => 1, 'xl' => 2])
                        ->helperText(__('Optional. Arabic is shown when left empty.')),
                    TextInput::make('side')->label('Sender / recipient (ar)')->maxLength(500)
                        ->extraInputAttributes($rtl)->columnSpan(['md' => 1, 'xl' => 2]),
                    TextInput::make('side_en')->label('Sender / recipient (en)')->maxLength(500)
                        ->extraInputAttributes($ltr)->columnSpan(['md' => 1, 'xl' => 2]),
                ]),
            Section::make(__('Classification'))
                ->description(__('Optional. Helps people find this letter later.'))
                ->icon('heroicon-o-tag')->columns(['default' => 1, 'md' => 2])->columnSpanFull()
                ->components([
                    Select::make('general_category_id')->relationship('generalCategory', 'name')->searchable()->preload(),
                    Select::make('correspondence_country_id')->relationship('country', 'name')->label('Country / party')->searchable()->preload(),
                    Select::make('financial_category_id')->relationship('financialCategory', 'name')->searchable()->preload(),
                    Select::make('administrative_category_id')->relationship('administrativeCategory', 'name')->searchable()->preload(),
                    Select::make('school_year_id')->relationship('schoolYear', 'name')->label('School year')->preload()->live()
                        // A program belongs to one school year, so a stale pick must not survive a year change.
                        ->afterStateUpdated(fn (Set $set) => $set('program_id', null)),
                    Select::make('program_id')
                        ->relationship('program', 'name', fn (Builder $query, Get $get) => $query->when($get('school_year_id'), fn ($q, $year) => $q->where('school_year_id', $year)))
                        ->searchable()->preload()
                        ->helperText(__('Pick a school year first to shorten this list.')),
                    Select::make('units')->relationship('units', 'name')->multiple()->preload()->columnSpanFull()
                        ->helperText(__('Admins limited to units see only letters of their units.'))
                        // A unit-limited admin starts with their own units, so a new letter stays visible to them.
                        ->default(fn () => Filament::auth()->user()?->accessibleUnits()->pluck('units.id')->all() ?? []),
                ]),
            Section::make(__('Thread'))
                ->description(__('If this letter answers an earlier one, pick it here.'))
                ->icon('heroicon-o-arrow-uturn-left')->columnSpanFull()
                ->collapsible()->collapsed(fn (?Correspondence $record) => blank($record?->parent_id))
                ->components([
                    Select::make('parent_id')
                        ->label('Reply to')
                        ->placeholder(__('Search by code or subject'))
                        ->relationship('parent', 'code', fn (Builder $query, ?Correspondence $record) => $query
                            ->visibleTo(Filament::auth()->user())
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey())))
                        ->getOptionLabelFromRecordUsing(fn (Correspondence $record) => "{$record->code} — {$record->subject}")
                        ->searchable(['code', 'subject']),
                ]),
        ]);
    }
}
