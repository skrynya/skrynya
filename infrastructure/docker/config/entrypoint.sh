#!/bin/sh
set -eu
cd /app
export HOME=/tmp

# Prepare only runtime-writable directories; don't re-own source or bundled assets.
install -d -o www-data -g www-data -m 0750 /run/skrynya-http
mkdir -p storage/app/private storage/app/public storage/framework/views \
    storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${SKRYNYA_CONTAINER_MODE:-}" = development ]; then
    chown www-data:www-data vendor node_modules
    if [ -z "${APP_KEY:-}" ]; then
        umask 077
        if [ ! -s /var/lib/skrynya/app-key ]; then
            php -r 'echo "base64:", base64_encode(random_bytes(32)), PHP_EOL;' > /var/lib/skrynya/app-key.tmp
            mv /var/lib/skrynya/app-key.tmp /var/lib/skrynya/app-key
        fi
        APP_KEY="$(cat /var/lib/skrynya/app-key)"
        export APP_KEY
        umask 022
    fi
else
    : "${APP_KEY:?Set APP_KEY at runtime}"
fi

# One-off commands don't start services or apply migrations automatically.
if [ "${1:-}" != supervisord ]; then
    exec su-exec www-data "$@"
fi

if [ "${SKRYNYA_CONTAINER_MODE:-}" = development ]; then
    su-exec www-data composer install --no-interaction --prefer-dist --no-scripts
    su-exec www-data php artisan package:discover --ansi
    if [ -f package-lock.json ]; then
        su-exec www-data npm ci --no-audit --no-fund
    else
        su-exec www-data npm install --no-audit --no-fund --package-lock=false
    fi
    su-exec www-data php artisan config:clear
    su-exec www-data php artisan migrate --force
    su-exec www-data npm run build
fi

# After migrations, synchronize AppVersion if this build is a release.
su-exec www-data php artisan changelog:sync-configured

exec "$@"
