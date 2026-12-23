<?php

namespace App\Filament\Pages;

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\MailSettings;
use App\Settings\SeoSettings;
use App\Support\SafeImage;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

/**
 * One tabbed page for all site settings. General is the bound settings class;
 * the contact and mail tabs are nested under their group key and saved to their own classes.
 */
class General extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = GeneralSettings::class;

    protected static ?int $navigationSort = 1;

    public function getTitle(): string|Htmlable
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Website settings');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Settings');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label(__('Send test email'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->schema([
                    TextInput::make('to')->label(__('Send to'))->email()->required()
                        ->default(fn () => Filament::auth()->user()?->email),
                ])
                ->action(function (array $data): void {
                    try {
                        Mail::raw(__('This is a test email from :site.', ['site' => config('app.name')]), fn ($m) => $m
                            ->to($data['to'])->subject(__('Test email')));
                    } catch (\Throwable $e) {
                        Notification::make()->danger()->title(__('Email could not be sent'))->body($e->getMessage())->send();

                        return;
                    }
                    Notification::make()->success()->title(__('Test email sent'))->send();
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['contact'] = app(ContactSettings::class)->toArray();
        $data['seo'] = app(SeoSettings::class)->toArray();
        // The stored password never goes to the browser; blank on save keeps it.
        $data['mail'] = array_merge(app(MailSettings::class)->toArray(), ['password' => null]);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $contact = app(ContactSettings::class);
        $contact->fill($data['contact'] ?? [])->save();

        $mail = app(MailSettings::class);
        $values = $data['mail'] ?? [];
        $values['port'] = filled($values['port'] ?? null) ? (int) $values['port'] : null;
        if (blank($values['password'] ?? null)) {
            unset($values['password']);
        }
        $mail->fill($values)->save();

        app(SeoSettings::class)->fill($data['seo'] ?? [])->save();

        unset($data['contact'], $data['mail'], $data['seo']);

        return $data;
    }

    protected static function isSuperAdmin(): bool
    {
        return (bool) Filament::auth()->user()?->hasRole(config('filament-shield.super_admin.name'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Website'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->columns(2)
                            ->schema([
                                TextInput::make('website_name')->label(__('Website title (English)'))->required(),
                                TextInput::make('website_name_ar')->label(__('Website title (Arabic)'))->extraInputAttributes(['dir' => 'rtl']),
                                TextInput::make('tagline_en')->label(__('Tagline (English)')),
                                TextInput::make('tagline_ar')->label(__('Tagline (Arabic)'))->extraInputAttributes(['dir' => 'rtl']),
                                Textarea::make('meta_description_en')->label(__('Default meta description (English)'))->rows(3)->maxLength(300),
                                Textarea::make('meta_description_ar')->label(__('Default meta description (Arabic)'))->rows(3)->maxLength(300)->extraInputAttributes(['dir' => 'rtl']),
                            ]),
                        Tab::make(__('Logos & icon'))
                            ->icon(Heroicon::OutlinedPhoto)
                            ->columns(2)
                            ->schema([
                                SafeImage::apply(FileUpload::make('logo'))->directory('settings'),
                                SafeImage::apply(FileUpload::make('favicon'), allowIco: true)->directory('settings'),
                            ]),
                        Tab::make(__('Contact information'))
                            ->icon(Heroicon::OutlinedPhone)
                            ->columns(2)
                            ->statePath('contact')
                            ->schema([
                                TextInput::make('email')->email(),
                                TextInput::make('whatsapp')->numeric()->tel(),
                                Textarea::make('phones')->label(__('Phone numbers'))->rows(2)
                                    ->helperText(__('One number per line.')),
                                Textarea::make('address_en')->label(__('Address (English)'))->rows(2),
                                Textarea::make('address_ar')->label(__('Address (Arabic)'))->rows(2)->extraInputAttributes(['dir' => 'rtl']),
                                Textarea::make('hours_en')->label(__('Library work hours (English)'))->rows(3)
                                    ->helperText(__('One item per line; the second line is shown large. Leave both empty to hide the section.')),
                                Textarea::make('hours_ar')->label(__('Library work hours (Arabic)'))->rows(3)->extraInputAttributes(['dir' => 'rtl']),
                            ]),
                        Tab::make(__('Email'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->columns(2)
                            ->statePath('mail')
                            ->schema([
                                TextInput::make('host')->label(__('SMTP host'))
                                    ->helperText(__('Leave empty to use the server (.env) mail settings.')),
                                TextInput::make('port')->label(__('SMTP port'))->numeric()->placeholder('587'),
                                Select::make('encryption')->label(__('Encryption'))
                                    ->options(['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL'])->placeholder(__('None / auto')),
                                TextInput::make('username')->label(__('SMTP username')),
                                TextInput::make('password')->label(__('SMTP password'))->password()->revealable()
                                    ->helperText(__('Leave empty to keep the current password.')),
                                TextInput::make('from_address')->label(__('From address'))->email(),
                                TextInput::make('from_name')->label(__('From name')),
                            ]),
                        Tab::make(__('SEO'))
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->columns(2)
                            ->statePath('seo')
                            ->schema([
                                Toggle::make('allow_indexing')->label(__('Allow search engines to index the site'))
                                    ->helperText(__('Off: robots.txt blocks everything and pages send "noindex".')),
                                SafeImage::apply(FileUpload::make('og_image'))->label(__('Social share image'))->directory('settings')
                                    ->helperText(__('Shown when a page is shared on social media. 1200×630 px works best.')),
                                TextInput::make('google_site_verification')->label(__('Google Search Console verification code'))
                                    ->helperText(__('Only the content="..." value of the meta tag.')),
                                TextInput::make('bing_site_verification')->label(__('Bing Webmaster verification code')),
                                Textarea::make('robots_extra')->label(__('Extra robots.txt rules'))->rows(3)->columnSpanFull(),
                                // Raw HTML on every public page: limited to super admins so a settings permission can't become script injection.
                                Textarea::make('head_code')->label(__('Extra code before </head> (e.g. Meta Pixel)'))->rows(4)->columnSpanFull()
                                    ->visible(fn (): bool => static::isSuperAdmin()),
                                Textarea::make('body_code')->label(__('Extra code before </body>'))->rows(4)->columnSpanFull()
                                    ->visible(fn (): bool => static::isSuperAdmin()),
                            ]),
                    ]),
            ]);
    }
}
