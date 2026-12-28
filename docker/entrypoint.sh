#!/bin/sh
set -eu
umask 0027

cd /var/www/html
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /run/nginx
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX,o-rwx storage bootstrap/cache

# One-off commands (migrations, seeding, key generation) run as the application user.
# Migrations and seeding are deliberately never run by the web startup path.
if [ "${1:-}" != "/usr/bin/supervisord" ]; then
    if [ "$#" -eq 0 ]; then
        echo 'No container command was supplied.' >&2
        exit 1
    fi
    exec gosu www-data "$@"
fi

if [ -z "${APP_KEY:-}" ] || [ -z "${APP_URL:-}" ]; then
    echo 'Set APP_KEY and the canonical APP_URL through runtime environment variables.' >&2
    exit 1
fi

# Rebuild caches from runtime settings, never from build-machine credentials.
gosu www-data php artisan config:cache
gosu www-data php artisan route:cache
gosu www-data php artisan view:cache

exec "$@"
