#!/bin/sh
set -eu

cd /var/www/html

php artisan migrate --force || php artisan migrate --force
php artisan db:seed --force

if [ "${CONTAINER_ROLE:-app}" = "sync" ]; then
    php artisan cve:backfill-queue --release-only
    php artisan cve:sync --if-needed
    exec php artisan schedule:work
fi

exec php artisan serve --host=0.0.0.0 --port=8000
