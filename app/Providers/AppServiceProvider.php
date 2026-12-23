<?php

namespace App\Providers;

use Amzad\FilamentTranslatableGroup\TranslatableGroup;
use App\Models\Admin;
use App\Models\Correspondence;
use App\Models\CorrespondenceAttachment;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Settings\MailSettings;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LanguageSwitch::class, \App\Filament\LanguageSwitch::class);

        // Override Cache::rememberForever to handle missing cache table during migrations
        $this->app->booting(function () {
            if (! Schema::hasTable('cache')) {
                // Temporarily use array cache during migrations
                config(['cache.default' => 'array']);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // SMTP saved under Admin → Settings → Email overrides .env, applied only when mail is first used.
        $this->callAfterResolving('mail.manager', function (): void {
            try {
                app(MailSettings::class)->apply();
            } catch (\Throwable) {
                // Settings table not migrated yet: keep .env mail config.
            }
        });

        // Lives here, not in the policies, because shield:generate overwrites those.
        Gate::before(function ($user, string $ability, array $arguments): ?bool {
            $target = $arguments[0] ?? null;

            // Unit/category limits: a letter outside them is off-limits for every ability (attachments and downloads included).
            if ($target instanceof Correspondence && method_exists($user, 'canAccessCorrespondence') && ! $user->canAccessCorrespondence($target)) {
                return false;
            }

            $deletes = in_array($ability, ['delete', 'forceDelete'], true);

            if (! $deletes && $ability !== 'update') {
                return null;
            }

            $isSuperAdmin = $user instanceof Admin && $user->isSuperAdmin();

            if ($target instanceof Admin) {
                $forbidden = ($deletes && $user->is($target)) || ($target->isSuperAdmin() && ! $isSuperAdmin);
            } elseif ($target instanceof Role) {
                // The admin form offers exactly these roles, so they can't be deleted.
                $forbidden = ($target->name === Utils::getSuperAdminName() && ($deletes || ! $isSuperAdmin))
                    || ($deletes && in_array($target->name, ['editor', 'viewer'], true));
            } else {
                $forbidden = false;
            }

            return $forbidden ? false : null;
        });

        Gate::policy(Activity::class, ActivityPolicy::class);

        // Library front end (web guard). Unit/category limits are applied by the Gate::before above.
        Gate::define('readCorrespondence', fn ($user, Correspondence $correspondence): bool => $user instanceof User
            && $user->canReadDetails());
        Gate::define('downloadCorrespondenceFile', fn ($user, CorrespondenceAttachment $attachment): bool => $user instanceof User
            && $user->can_download
            && Gate::forUser($user)->allows('readCorrespondence', $attachment->correspondence));

        Column::configureUsing(function (Column $column): void {
            $column->translateLabel();
        });

        Field::configureUsing(function (Field $field): void {
            $field->translateLabel();
        });

        // Relationship selects (and select filters, which use a Select inside) show lookup names in the UI language.
        Select::configureUsing(function (Select $select): void {
            $select->getOptionLabelFromRecordUsing(fn (Model $record, Select $component) => method_exists($record, 'localizedName')
                ? $record->localizedName()
                : $record->getAttribute($component->getRelationshipTitleAttribute()));
        });

        BaseFilter::configureUsing(function (BaseFilter $filter): void {
            $filter->translateLabel();
        });

        Tab::configureUsing(function (Tab $filter): void {
            $filter->translateLabel();
        });

        Blade::directive('setting', function ($expression) {
            return "<?php echo e(setting({$expression})); ?>";
        });

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(config('app.supported_locales'))
                ->displayLocale(config('app.locale'))
                ->flags([
                    'ar' => url('kuwait.png'),
                    'en' => url('english.png'),
                ]);
        });

        TranslatableGroup::configureUsing(function (TranslatableGroup $component) {
            $component
                ->localesLabels(config('app.locale_labels'))
                ->locales(config('app.supported_locales'))
                ->addDirectionByLocale();
        });

        Gate::define('viewApiDocs', function ($user = null) {
            return auth('admin')->check();
        });
    }
}
