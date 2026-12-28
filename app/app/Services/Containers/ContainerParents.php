<?php

namespace App\Services\Containers;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionSet;
use App\Models\Relations\InventoryMorphs;
use App\Models\Storage\Container;
use App\Services\Inventory\RootedHierarchy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ContainerParents
{
    private const VIEW_DOMAINS = [
        'location' => 'locations',
        'floor' => 'floors',
        'room' => 'rooms',
        'equipment' => 'equipments',
        'shelf' => 'shelfs',
        'vehicle' => 'vehicles',
        'container' => 'containers',
    ];

    public static function current(Container $container): ?string
    {
        return $container->parent_container_id !== null ? 'container:'.$container->parent_container_id
            : ($container->parent_id !== null ? $container->parent_type.':'.$container->parent_id : null);
    }

    public static function canViewType(string $type, PermissionSet $permissions): bool
    {
        return isset(self::VIEW_DOMAINS[$type]) && OrganizationAccessRequirements::allows($permissions, self::VIEW_DOMAINS[$type]);
    }

    public static function visibleCurrent(Container $container, PermissionSet $permissions): ?string
    {
        $current = self::current($container);
        if ($current === null) {
            return null;
        }
        $type = explode(':', $current, 2)[0];

        return self::canViewType($type, $permissions) ? $current : null;
    }

    /** @param list<string>|null $keys
     * @return list<array<string, mixed>>
     */
    public static function options(Organization $org, PermissionSet $permissions, ?array $keys = null): array
    {
        return ContainerParentOptions::read($org, $permissions, $keys);
    }

    /** Call inside the write transaction, after locking the organization row. */
    public static function apply(Container $container, Organization $org, PermissionSet $permissions, ?string $value): void
    {
        $current = self::current($container);
        if ($value === $current) {
            return;
        }
        if ($current !== null && self::visibleCurrent($container, $permissions) === null) {
            // Hidden existing parent is never removed by an ordinary metadata edit.
            abort_if($value !== null, 403);

            return;
        }
        if ($container->exists && DB::table('layout_positions')->where('container_id', $container->id)->exists()) {
            throw ValidationException::withMessages(['parent' => __('container.layout_in_use')]);
        }
        $container->fill(['parent_type' => null, 'parent_id' => null, 'parent_container_id' => null]);
        if ($value === null) {
            return;
        }
        [$type, $id] = explode(':', $value, 2);
        $parent = self::resolve($org, $permissions, $type, $id);
        if ($parent instanceof Container) {
            self::assertCanNest($container, $parent, $org);
            $container->parentContainer()->associate($parent);
        } else {
            $container->fill(['parent_type' => $type, 'parent_id' => (int) $id]);
        }
    }

    private static function resolve(Organization $org, PermissionSet $permissions, string $type, string $id): Model
    {
        abort_unless(self::canViewType($type, $permissions), 403);
        Validator::make(['parent' => $id], ['parent' => [new ShortflakeId]])->validate();
        $class = InventoryMorphs::MAP[$type];
        $parent = $class::query()->forOrganization($org)->lockForUpdate()->find($id);
        if ($parent === null || $parent->getAttribute('is_active') === false) {
            throw ValidationException::withMessages(['parent' => __('container.invalid_parent')]);
        }

        return $parent;
    }

    private static function assertCanNest(Container $container, Container $parent, Organization $org): void
    {
        if ($parent->id === $container->id || ! RootedHierarchy::query(
            Container::query()->forOrganization($org),
            'parent_container_id',
            $parent->id,
            $container->exists ? $container->id : null,
        )->exists()) {
            throw ValidationException::withMessages(['parent' => __('container.invalid_parent')]);
        }
    }
}
