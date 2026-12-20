#!/usr/bin/env bash
# Install composer dependencies and clear caches

echo "📦 Installing composer dependencies..."
if $IS_PRODUCTION; then
    if grep -qiE '^APP_DEBUG="?(true|1)' .env; then
        echo "❌ APP_DEBUG must be false in production."
        exit 1
    fi

    run_composer install --no-dev --no-interaction --optimize-autoloader
else
    run_composer install
fi
