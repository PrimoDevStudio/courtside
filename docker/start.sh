#!/bin/sh
# Container entrypoint for Railway and other single-container hosts.
set -e

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

if [ "$DEMO_MODE" = "true" ]; then
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
    # First boot of a real install: create the admin from the environment, if given.
    if [ -n "$COURTSIDE_ADMIN_EMAIL" ]; then
        php artisan courtside:install --no-interaction \
            --estate="${COURTSIDE_SITE_NAME:-}" \
            --name="${COURTSIDE_ADMIN_NAME:-Estate office}" \
            --email="$COURTSIDE_ADMIN_EMAIL" \
            --password="${COURTSIDE_ADMIN_PASSWORD:-}"
    fi
fi

php artisan optimize

# The scheduler expires waitlist offers every minute (and resets the demo nightly).
php artisan schedule:work >/dev/null 2>&1 &

exec frankenphp php-server --listen ":${PORT:-8080}" --root public/
