<?php

namespace App\Filament\Resources\Admins\Schemas;

use App\Filament\Forms\AccessLimitSelect;
use App\Models\Admin;
use App\Support\AccessLog;
use App\Support\SafeImage;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AdminForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->email()
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('mobile')
                    ->tel()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->rule(Password::default())
                    ->visibleOn('create'),
                SafeImage::apply(SpatieMediaLibraryFileUpload::make('image'))
                    ->collection('admins'),
                Select::make('roles')
                    ->relationship('roles', 'name', fn (Builder $query) => $query->where('guard_name', 'admin'))
                    // Roles decide access, so only super admins assign them, and never their own.
                    ->visible(fn (?Admin $record): bool => Filament::auth()->user()->isSuperAdmin() && ! Filament::auth()->user()->is($record))
                    ->saveRelationshipsUsing(function (Admin $record, ?array $state): void {
                        $old = $record->roles()->pluck('name');
                        $record->syncRoles(Role::findMany($state ?? []));
                        AccessLog::changed($record, 'roles', $old, $record->roles()->pluck('name'));
                    })
                    ->multiple()
                    ->preload()
                    ->searchable(),
                // Which letters the admin sees. Same rule as roles: super admins only, never their own.
                ...array_map(
                    fn (Select $limit) => $limit->visible(fn (?Admin $record): bool => Filament::auth()->user()->isSuperAdmin() && ! Filament::auth()->user()->is($record)),
                    [AccessLimitSelect::make('accessibleUnits', 'Limit to units'), AccessLimitSelect::make('accessibleCategories', 'Limit to general categories')],
                ),
            ]);
    }
}
