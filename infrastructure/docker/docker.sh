#!/bin/sh
set -eu
directory="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"

mode="${1:-}"
case "$mode" in
    dev)
        file=compose.yaml
        export SKRYNYA_UID="${SKRYNYA_UID:-$(id -u)}" SKRYNYA_GID="${SKRYNYA_GID:-$(id -g)}"
        ;;
    prod) file=compose.production.yaml ;;
    *) printf 'Usage: %s {dev|prod} <docker compose command> [args...]\n' "$0" >&2; exit 2 ;;
esac
shift

# Re-enter so local Artisan commands use the same stored APP_KEY as PHP-FPM.
if [ "${1:-}" = artisan ]; then
    shift
    set -- exec php skrynya-entrypoint php artisan "$@"
fi

if [ "$mode" = dev ] && [ -n "${SKRYNYA_TAILSCALE_IP:-}" ]; then
    set -- -f "$directory/compose.tailscale.yaml" "$@"
fi

exec docker compose --env-file "${SKRYNYA_DOCKER_ENV_FILE:-/dev/null}" \
    -f "$directory/$file" "$@"
