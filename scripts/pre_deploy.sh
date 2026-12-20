#!/usr/bin/env bash
# Pull latest code, check .env and vendor directory

FRESH_INSTALLATION=false

echo "📥 Pulling latest code..."
git pull

if [ ! -f .env ]; then
    echo "⚙️ Copying .env.example to .env..."
    cp .env.example .env
    echo "✍️ Please edit your .env file and rerun the script."
    exit 1
fi

# The app cannot boot without a key, so "artisan key:generate" cannot create the first one.
# Replacing an existing key would make encrypted data (MFA secrets, sessions) unreadable.
if ! grep -q '^APP_KEY=.' .env; then
    echo "🔑 Generating APP_KEY..."
    NEW_KEY="$(run_php -r 'echo "base64:".base64_encode(random_bytes(32));')"
    sed -i.bak "s|^APP_KEY=.*|APP_KEY=$NEW_KEY|" .env
    rm .env.bak
fi

# The marker outlives a failed first run, so the rerun still does the fresh install tasks.
FRESH_MARKER="storage/app/.fresh-install-pending"
if [ ! -d "vendor" ]; then
    touch "$FRESH_MARKER"
fi
if [ -f "$FRESH_MARKER" ]; then
    FRESH_INSTALLATION=true
fi

echo "🆕 Fresh installation: $FRESH_INSTALLATION"
export FRESH_INSTALLATION
