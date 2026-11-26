#!/bin/bash
# Container start-up.
#   CONTAINER_ROLE=app (default): prepare storage, cache config, migrate, seed once, run Apache
#   CONTAINER_ROLE=queue|scheduler: cache config only, then run the given command
set -e
cd /var/www/html

ROLE="${CONTAINER_ROLE:-app}"

if [ "$ROLE" = "app" ]; then
    # storage/ is a persistent volume; make sure its structure exists
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs storage/app/public
fi

php artisan config:cache

if [ "$ROLE" = "app" ]; then
    php artisan view:cache || echo "view:cache failed, continuing"

    php artisan migrate --force

    # Seed default data (admin user, permissions, settings) only on first start
    if [ ! -f storage/.seeded ]; then
        php artisan db:seed --force
        touch storage/.seeded
    fi
fi

# Artisan may have run as root above; hand files back to Apache's user
if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
