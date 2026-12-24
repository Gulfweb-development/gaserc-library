<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Support\SafeImage;
use Filament\Facades\Filament;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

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
                            ->autocomplete('new-password')
                            ->rule(Password::default())
                            // Edit = super admin password reset; blank keeps the current one.
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->label(fn (string $operation): string => $operation === 'create' ? __('Password') : __('New password'))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('Leave empty to keep the current password.') : null)
                            ->visible(fn (string $operation): bool => $operation === 'create' || (bool) Filament::auth()->user()?->isSuperAdmin()),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText(__('Disabled users cannot log in to the library.'))
                            ->default(true),
                        SafeImage::apply(SpatieMediaLibraryFileUpload::make('image'))
                            ->collection('users'),
                    ]),
                    Tab::make('Library access')->schema(LibraryAccessFields::make()),
                ]),
            ]);
    }
}
