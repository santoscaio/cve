#!/bin/sh
set -eu

cd /var/www/html

# Both containers must share one key. An explicit APP_KEY is left unchanged.
if [ -z "${APP_KEY:-}" ]; then
    mkdir -p /data
    if [ ! -s /data/app.key ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app.key
        chmod 600 /data/app.key
    fi
    APP_KEY="$(cat /data/app.key)"
    export APP_KEY
fi

# A database name copied from the MySQL settings is not a SQLite file path.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    db="${DB_DATABASE:-/data/database.sqlite}"
    case "$db" in
        /*|:memory:) ;;
        *)
            db=/data/database.sqlite
            DB_DATABASE="$db"
            export DB_DATABASE
            ;;
    esac
    if [ "$db" != ":memory:" ]; then
        mkdir -p "$(dirname "$db")"
        touch "$db"
    fi
fi

php artisan migrate --force || php artisan migrate --force
php artisan db:seed --force

if [ "${CONTAINER_ROLE:-app}" = "sync" ]; then
    php artisan cve:backfill-queue --release-only
    php artisan cve:sync --if-needed
    exec php artisan schedule:work
fi

exec php artisan serve --host=0.0.0.0 --port=8000
