<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Forms\AccessLimitSelect;
use App\Models\User;
use App\Support\AccessLog;
use App\Support\SafeImage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()->columnSpanFull()->tabs([
                    Tab::make('Account')->columns(2)->schema([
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
                            ->collection('users'),
                    ]),
                    // Library access: no role = public details only; "staff" = full details and files.
                    Tab::make('Library access')->schema([
                        Select::make('roles')
                            ->relationship('roles', 'name', fn (Builder $query) => $query->where('guard_name', 'user'))
                            ->saveRelationshipsUsing(function (User $record, ?array $state): void {
                                $old = $record->roles()->pluck('name');
                                $record->syncRoles(Role::findMany($state ?? []));
                                AccessLog::changed($record, 'roles', $old, $record->roles()->pluck('name'));
                            })
                            ->multiple()
                            ->preload(),
                        AccessLimitSelect::make('accessibleUnits', 'Limit to units'),
                        AccessLimitSelect::make('accessibleCategories', 'Limit to general categories'),
                    ]),
                ]),
            ]);
    }
}
