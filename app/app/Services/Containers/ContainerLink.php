<?php

namespace App\Services\Containers;

use App\Models\Storage\Container;
use Illuminate\Support\Str;
use Skrynya\Laravel\Organizations\Models\Organization;

/** Keep old sticker links usable without treating a code as an authorization boundary. */
final class ContainerLink
{
    public const SEGMENT = '[A-Za-z0-9][A-Za-z0-9._-]{0,254}';

    public static function validSegment(string $value): bool
    {
        return preg_match('/\A'.self::SEGMENT.'\z/D', $value) === 1;
    }

    public static function supportsCode(Container $container): bool
    {
        return self::validSegment($container->container_type) && self::validSegment($container->code);
    }

    /** @param array<string, mixed> $query */
    public static function href(Container $container, bool $absolute = false, array $query = []): string
    {
        if (! self::supportsCode($container)) {
            // Never break previously saved records with non-URL-safe identifiers.
            return route('containers.show-id', ['organization' => $container->organization_id, 'container' => $container->id] + $query, absolute: $absolute);
        }

        // The query parameter disambiguates the same code in different organizations.
        // Existing stickers without it still open in the active organization.
        return route('containers.show', [
            'containerType' => Str::lower($container->container_type),
            'code' => Str::lower($container->code),
            'organization' => $container->organization_id,
        ] + $query, absolute: $absolute);
    }

    public static function find(Organization $org, string $type, string $code): ?Container
    {
        $matches = Container::query()->forOrganization($org)
            ->whereRaw('lower(container_type) = ?', [Str::lower($type)])
            ->whereRaw('lower(code) = ?', [Str::lower($code)])
            ->limit(2)->get();

        // Old backups may contain case-only duplicates. Never open an arbitrary match.
        return $matches->count() === 1 ? $matches->first() : null;
    }

    public static function resolve(Organization $org, string $type, string $code): Container
    {
        $container = self::find($org, $type, $code);
        abort_unless($container instanceof Container, 404);

        return $container;
    }
}
