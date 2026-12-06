#!/bin/sh
# Container entrypoint for Railway and other single-container hosts.
set -e

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

if [ "$DEMO_MODE" = "true" ]; then
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
fi

php artisan optimize

# The scheduler expires waitlist offers every minute (and resets the demo nightly).
php artisan schedule:work >/dev/null 2>&1 &

exec frankenphp php-server --listen ":${PORT:-8080}" --root public/
