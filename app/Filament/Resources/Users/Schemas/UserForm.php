<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Support\SafeImage;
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
                            ->required()
                            ->rule(Password::default())
                            ->visibleOn('create'),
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
