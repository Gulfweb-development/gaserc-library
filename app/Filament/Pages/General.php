<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use App\Support\SafeImage;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class General extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = GeneralSettings::class;

    protected static ?int $navigationSort = 1;

    public function getTitle(): string|Htmlable
    {
        return __('General');
    }

    public static function getNavigationLabel(): string
    {
        return __('General');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('website_name')
                    ->columnSpanFull(),
                SafeImage::apply(FileUpload::make('logo'))
                    ->directory('settings'),
                SafeImage::apply(FileUpload::make('favicon'), allowIco: true)
                    ->directory('settings'),
            ]);
    }
}
