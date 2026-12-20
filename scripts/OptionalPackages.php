<?php

namespace Scripts;

use Composer\IO\IOInterface;
use Composer\Script\Event;

/**
 * Runs on `composer install`: asks once per checkout whether to add the optional packages.
 * Skipped in non-interactive runs (CI, --no-interaction, deploys). Delete the marker file to be asked again.
 */
class OptionalPackages
{
    private const MARKER = 'storage/app/.optional-packages-asked';

    public static function ask(Event $event): void
    {
        $io = $event->getIO();

        if (! $io->isInteractive() || file_exists(self::MARKER)) {
            return;
        }

        $required = $event->getComposer()->getPackage()->getRequires();
        $php = escapeshellarg(PHP_BINARY);
        $composer = $php.' '.escapeshellarg((string) getenv('COMPOSER_BINARY'));
        $ok = true;

        $packages = [
            // install:api requires sanctum, publishes its config/migration and registers routes/api.php.
            'laravel/sanctum' => ['API token auth + routes/api.php', fn () => self::run("$php artisan install:api --without-migration-prompt", $io)
                && self::addApiTokensTrait($io)],
            'dedoc/scramble' => ['API docs at /docs/api, admins only', fn () => self::run("$composer require dedoc/scramble", $io)
                && self::run("$php artisan vendor:publish --tag=scramble-config", $io)],
            // Tables load from the package's own migrations; data is seeded later with WorldSeeder.
            'nnjeim/world' => ['countries/states/cities data for App\Models\Country, State, City', fn () => self::run("$composer require nnjeim/world", $io)
                && self::run("$php artisan vendor:publish --tag=world", $io)
                && self::disableWorldGeolocate()
                && self::info($io, 'After migrating, seed it with: php artisan db:seed --class=WorldSeeder')],
        ];

        foreach ($packages as $name => [$description, $install]) {
            if (! isset($required[$name])
                && $io->askConfirmation("Install <info>$name</info> ($description)? [y/N] ", false)) {
                $ok = $install() && $ok;
            }
        }

        if ($ok) {
            file_put_contents(self::MARKER, date('c'));
        }
    }

    private static function run(string $command, IOInterface $io): bool
    {
        passthru($command, $code);

        if ($code !== 0) {
            $io->writeError("<error>Failed: $command</error> (you will be asked again on the next install)");
        }

        return $code === 0;
    }

    private static function info(IOInterface $io, string $message): bool
    {
        $io->write("<comment>$message</comment>");

        return true;
    }

    private static function disableWorldGeolocate(): bool
    {
        $path = 'config/world.php';
        $config = file_get_contents($path);

        return file_put_contents($path, preg_replace("/'geolocate' => true,/", "'geolocate' => false,", $config, 1)) !== false;
    }

    private static function addApiTokensTrait(IOInterface $io): bool
    {
        $path = 'app/Models/User.php';
        $source = file_get_contents($path);

        if (str_contains($source, 'HasApiTokens')) {
            return true;
        }

        $updated = str_replace(
            ['use Illuminate\Notifications\Notifiable;', 'use HasFactory,'],
            ["use Illuminate\\Notifications\\Notifiable;\nuse Laravel\\Sanctum\\HasApiTokens;", 'use HasApiTokens, HasFactory,'],
            $source,
        );

        if (substr_count($updated, 'HasApiTokens') !== 2) {
            return self::info($io, 'Add the Laravel\Sanctum\HasApiTokens trait to App\Models\User manually.');
        }

        return file_put_contents($path, $updated) !== false;
    }
}
