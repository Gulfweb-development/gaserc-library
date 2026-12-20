#!/usr/bin/env bash
# Run migrations and fresh install tasks

echo "🗄️ Running migrations..."
run_php artisan migrate --force

if $FRESH_INSTALLATION; then
    echo "🆕 Running fresh install tasks..."

    run_php artisan storage:link
    run_php artisan shield:install admin --no-interaction
    # It asks for a name, email and password, so it needs a terminal.
    if [ -t 0 ]; then
        run_php artisan shield:super-admin --panel=admin
    else
        echo "⚠️ No terminal: create the super admin with: php artisan shield:super-admin --panel=admin"
    fi
    # nnjeim/world is optional; its seeder only exists when it was installed.
    if [ -f database/seeders/WorldSeeder.php ]; then
        run_php -d memory_limit=1G -d max_execution_time=300 artisan db:seed --class=WorldSeeder
    fi
fi

run_php artisan shield:generate --all --panel=admin --no-interaction
rm -f "$FRESH_MARKER"
