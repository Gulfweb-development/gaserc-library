<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Schemas\LibraryAccessFields;
use App\Filament\Tables\TableExport;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => $record->image_url),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('mobile')
                    ->searchable(),
                TextColumn::make('status')
                    ->state(fn (User $record): string => match (true) {
                        ! $record->reviewed_at => 'Pending',
                        ! $record->is_active => 'Disabled',
                        default => 'Approved',
                    })
                    ->formatStateUsing(fn (string $state): string => __($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pending' => 'warning',
                        'Disabled' => 'danger',
                        default => 'success',
                    }),
                TextColumn::make('access')
                    ->label('Library access')
                    ->formatStateUsing(fn (string $state, User $record): string => match ($state) {
                        User::ACCESS_FULL => __('Full'),
                        User::ACCESS_UNITS => $record->accessibleUnits->pluck('name')->join('، '),
                        default => __('Public'),
                    })
                    ->description(fn (User $record): ?string => $record->access !== User::ACCESS_PUBLIC && $record->can_download ? __('Can download files') : null)
                    ->badge()
                    ->color(fn (string $state): string => $state === User::ACCESS_PUBLIC ? 'gray' : 'primary'),
                ToggleColumn::make('is_active')
                    ->label('Active'),
                TextColumn::make('created_at')
                    ->label('Registered')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('pending')
                    ->label('Waiting for approval')
                    ->query(fn (Builder $query) => $query->whereNull('reviewed_at')),
                TernaryFilter::make('is_active')
                    ->label('Active'),
                SelectFilter::make('access')
                    ->label('Library access')
                    ->options([
                        User::ACCESS_PUBLIC => __('Public'),
                        User::ACCESS_FULL => __('Full'),
                        User::ACCESS_UNITS => __('Selected units'),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with('accessibleUnits'))
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (User $record): bool => ! $record->reviewed_at)
                    ->authorize('update')
                    ->schema(LibraryAccessFields::make())
                    ->action(fn (User $record, array $data) => $record->review(true, $data)),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (User $record): bool => ! $record->reviewed_at)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription(__('The account will be disabled and cannot log in.'))
                    ->action(fn (User $record) => $record->review(false)),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                TableExport::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
