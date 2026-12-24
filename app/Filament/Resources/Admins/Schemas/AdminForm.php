<?php

namespace App\Filament\Resources\Admins\Schemas;

use App\Filament\Forms\AccessLimitSelect;
use App\Models\Admin;
use App\Support\AccessLog;
use App\Support\SafeImage;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AdminForm
{
    /** Role name => [label, description], in the order shown. */
    public const ROLES = [
        'super_admin' => ['Super admin', 'Everything, including admins, library users, settings and logs.'],
        'editor' => ['Editor', 'Add and edit letters.'],
        'viewer' => ['Viewer', 'Read letters only.'],
    ];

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
                            ->autocomplete('new-password')
                            ->rule(Password::default())
                            // Edit = super admin password reset; blank keeps the current one.
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->label(fn (string $operation): string => $operation === 'create' ? __('Password') : __('New password'))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('Leave empty to keep the current password.') : null)
                            ->visible(fn (string $operation): bool => $operation === 'create' || (bool) Filament::auth()->user()?->isSuperAdmin()),
                        SafeImage::apply(SpatieMediaLibraryFileUpload::make('image'))
                            ->collection('admins'),
                    ]),
                    // Roles and limits decide access, so only super admins set them, and never their own.
                    Tab::make('Access')
                        ->visible(fn (?Admin $record): bool => Filament::auth()->user()->isSuperAdmin() && ! Filament::auth()->user()->is($record))
                        ->schema([
                            // One role per admin: the three fixed levels first, then any custom role made on the Roles page.
                            Radio::make('role')
                                ->label('Role')
                                ->options(fn () => Role::where('guard_name', 'admin')->pluck('name')
                                    ->sortBy(fn (string $name) => array_flip(array_keys(self::ROLES))[$name] ?? 99)
                                    ->mapWithKeys(fn (string $name) => [$name => __(self::ROLES[$name][0] ?? Str::headline($name))]))
                                ->descriptions(collect(self::ROLES)->map(fn (array $role): string => __($role[1]))->all())
                                ->required()
                                ->afterStateHydrated(fn (Radio $component, ?Admin $record) => $component->state($record?->roles->first()?->name))
                                ->dehydrated(false)
                                ->saveRelationshipsUsing(function (Admin $record, ?string $state): void {
                                    $old = $record->roles()->pluck('name');
                                    $record->syncRoles(Role::findByName($state, 'admin'));
                                    AccessLog::changed($record, 'roles', $old, $record->roles()->pluck('name'));
                                }),
                            // Which letters the admin sees.
                            AccessLimitSelect::make('accessibleUnits', 'Limit to units'),
                            AccessLimitSelect::make('accessibleCategories', 'Limit to general categories'),
                        ]),
                ]),
            ]);
    }
}
