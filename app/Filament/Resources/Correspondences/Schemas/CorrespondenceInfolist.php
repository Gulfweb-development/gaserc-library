<?php

namespace App\Filament\Resources\Correspondences\Schemas;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CorrespondenceInfolist
{
    private static function visible($relation): ?Correspondence
    {
        return $relation->visibleTo(Filament::auth()->user())->first();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Letter'))->columns(2)->components([
                TextEntry::make('code'),
                TextEntry::make('barcode')->placeholder('—'),
                TextEntry::make('subject')->label('Subject (ar)'),
                TextEntry::make('subject_en')->label('Subject (en)')->placeholder('—'),
                TextEntry::make('side')->label('Sender / recipient (ar)')->placeholder('—'),
                TextEntry::make('side_en')->label('Sender / recipient (en)')->placeholder('—'),
                TextEntry::make('messageType.label')->label('Direction')->badge(),
                TextEntry::make('message_date')->date()->placeholder('—'),
            ]),
            Section::make(__('Classification'))->columns(2)->components([
                TextEntry::make('generalCategory.label')->label('General category')->placeholder('—'),
                TextEntry::make('country.label')->label('Country / party')->placeholder('—'),
                TextEntry::make('financialCategory.label')->label('Financial category')->placeholder('—'),
                TextEntry::make('administrativeCategory.label')->label('Administrative category')->placeholder('—'),
                TextEntry::make('schoolYear.label')->label('School year')->placeholder('—'),
                TextEntry::make('program.label')->label('Program')->placeholder('—'),
                TextEntry::make('units.label')->label('Units')->badge()->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('Thread'))->components([
                // Parent and replies outside the admin's limits are not shown (only the parent's code is).
                TextEntry::make('parent_link')
                    ->label('Reply to')
                    ->state(fn (Correspondence $record) => self::visible($record->parent()))
                    ->formatStateUsing(fn (Correspondence $state) => "{$state->code} — {$state->subject}")
                    ->url(fn (Correspondence $record) => ($parent = self::visible($record->parent())) ? CorrespondenceResource::getUrl('view', ['record' => $parent]) : null)
                    // Legacy reference that matched no letter, or a parent the admin can't see.
                    ->placeholder(fn (Correspondence $record) => $record->parent?->code ?? $record->parent_code ?? '—'),
                RepeatableEntry::make('replies')
                    ->label('Replies')
                    ->state(fn (Correspondence $record) => $record->replies()->visibleTo(Filament::auth()->user())->get())
                    ->placeholder('—')
                    ->components([
                        TextEntry::make('code')
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state, Correspondence $record) => "{$record->code} — {$record->subject}")
                            ->url(fn (Correspondence $record) => CorrespondenceResource::getUrl('view', ['record' => $record])),
                    ]),
            ]),
        ]);
    }
}
