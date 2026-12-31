#!/bin/sh
set -eu
directory="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
runner="$directory/infrastructure/docker/docker.sh"

case "${1:-}" in
    help|-h|--help)
        cat <<'HELP'
Usage: ./dev-docker.sh [command] [options]

No command (or an up option such as -d) starts the dev stack.
Compose commands such as up, down, build, ps and logs are forwarded as-is.

Shortcuts:
  tailscale [off]            Enable private tailnet access (or restore localhost-only)
  artisan|art [...]          Run Artisan with the dev app key
  composer [...]             Run Composer in the PHP container
  npm [...]                  Run npm in the PHP container
  test|pest [...]             Run Pest against the dedicated PostgreSQL test database
  sh|bash|shell [service]    Open an Alpine shell (default: php)
HELP
        ;;
    '')
        exec "$runner" dev up
        ;;
    -*)
        exec "$runner" dev up "$@"
        ;;
    tailscale)
        if [ "${2:-}" = off ]; then
            unset SKRYNYA_TAILSCALE_IP
        elif [ -z "${2:-}" ]; then
            SKRYNYA_TAILSCALE_IP="${SKRYNYA_TAILSCALE_IP:-$(tailscale ip -4)}"
            if ! printf '%s\n' "$SKRYNYA_TAILSCALE_IP" | awk -F. 'NF == 4 && $1 == 100 && $2 >= 64 && $2 <= 127 && $3 >= 0 && $3 <= 255 && $4 >= 0 && $4 <= 255 && /^[0-9.]+$/ {valid=1} END {exit !valid}'; then
                printf 'No valid Tailscale IPv4 address found.\n' >&2
                exit 1
            fi
            export SKRYNYA_TAILSCALE_IP
            printf 'Tailscale dev URL: http://%s:%s\n' "$SKRYNYA_TAILSCALE_IP" "${SKRYNYA_HTTP_PORT:-8087}"
        else
            printf 'Usage: ./dev-docker.sh tailscale [off]\n' >&2
            exit 2
        fi
        exec "$runner" dev up -d --no-deps php
        ;;
    artisan|art)
        shift
        exec "$runner" dev artisan "$@"
        ;;
    composer|npm)
        command="$1"
        shift
        exec "$runner" dev exec --user www-data php "$command" "$@"
        ;;
    test|pest)
        shift
        "$runner" dev up -d --wait test-database
        exec "$runner" dev exec \
            -e APP_ENV=testing -e APP_DEBUG=false -e API_DOMAIN=api.skrynya.test \
            -e DB_HOST=test-database -e DB_PORT=5432 \
            -e DB_DATABASE=skrynya_test -e DB_USERNAME=skrynya_test -e DB_PASSWORD=skrynya-test-only \
            -e DB_URL= -e APP_CONFIG_CACHE=/app/bootstrap/cache/config.testing.php \
            -e CACHE_STORE=array -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync -e ITEM_SEARCH_DRIVER=database \
            php skrynya-entrypoint php vendor/bin/pest "$@"
        ;;
    sh|bash|shell)
        shift
        service="${1:-php}"
        if [ "$#" -gt 0 ]; then shift; fi
        exec "$runner" dev exec "$service" sh "$@"
        ;;
    *)
        exec "$runner" dev "$@"
        ;;
esac
