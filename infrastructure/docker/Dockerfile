# syntax=docker/dockerfile:1
ARG PHP_IMAGE=ghcr.io/skrynya/laravel-php-image:8.6.1
FROM composer:2 AS composer-cli
FROM caddy:2-alpine AS caddy-cli

# Override PHP_IMAGE to use a different PHP base image.
FROM ${PHP_IMAGE} AS runtime
COPY --from=caddy-cli /usr/bin/caddy /usr/bin/caddy
RUN set -eu; \
    command -v php-fpm; \
    command -v supervisord; \
    command -v su-exec; \
    php --ri redis >/dev/null; \
    printf '%s\n' '* * * * * su-exec www-data php /app/artisan schedule:run >> /dev/stdout 2>&1' > /etc/crontabs/root

WORKDIR /app
COPY infrastructure/docker/config/Caddyfile /etc/caddy/Caddyfile
COPY infrastructure/docker/config/fpm.conf /etc/skrynya/fpm.conf
COPY infrastructure/docker/config/supervisord.conf /etc/supervisord.conf
COPY infrastructure/docker/config/php.ini /usr/local/etc/php/conf.d/zz-skrynya.ini
COPY --chmod=755 infrastructure/docker/config/entrypoint.sh /usr/local/bin/skrynya-entrypoint

EXPOSE 8000
HEALTHCHECK --interval=10s --timeout=4s --start-period=30s --retries=5 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8000/up
ENTRYPOINT ["skrynya-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]

FROM runtime AS tooling
RUN apk add --no-cache git unzip nodejs npm \
    && node -e 'if (Number(process.versions.node.split(".")[0]) < 22) process.exit(1)'
COPY --from=composer-cli /usr/bin/composer /usr/bin/composer

FROM tooling AS development
RUN apk add --no-cache chromium font-noto
ARG PUID=1000
ARG PGID=1000
RUN apk add --no-cache --virtual .users shadow \
    && groupmod -o -g "$PGID" www-data \
    && usermod -o -u "$PUID" -g www-data www-data \
    && apk del .users \
    && mkdir -p /app/vendor /app/node_modules /var/lib/skrynya
ENV SKRYNYA_CONTAINER_MODE=development
COPY infrastructure/docker/config/vite-supervisor.conf /etc/supervisor.d/vite.ini

FROM tooling AS builder
ENV COMPOSER_ALLOW_SUPERUSER=1 APP_ENV=production APP_DEBUG=false
COPY app/composer.* ./
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY app/package*.json app/.npmrc ./
RUN --mount=type=cache,target=/root/.npm \
    if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; \
    else npm install --no-audit --no-fund --package-lock=false; fi
COPY app/ ./
RUN mkdir -p bootstrap/cache storage/framework/views storage/framework/cache/data storage/framework/sessions \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && npm run build \
    && rm -rf node_modules \
    && test -f public/build/manifest.json

FROM runtime AS production
RUN apk add --no-cache nodejs chromium font-noto
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
COPY --from=builder --chown=www-data:www-data /app /app
RUN php-fpm -t -y /etc/skrynya/fpm.conf && caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
