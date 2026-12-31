<?php

namespace App\Services\Containers;

use App\Authorization\PermissionSet;
use App\Models\Relations\InventoryMorphs;
use App\Services\Inventory\InventoryIcons;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ContainerParentOptions
{
    /**
     * @param  list<string>|null  $keys
     * @param  list<string>|null  $types
     * @return list<array<string, mixed>>
     */
    public static function read(Organization $org, PermissionSet $permissions, ?array $keys = null, ?array $types = null): array
    {
        $ids = self::idsByType($keys ?? []);
        $options = [];
        foreach ($types ?? [...InventoryMorphs::CONTAINER_PARENTS, 'container'] as $type) {
            if (! ContainerParents::canViewType($type, $permissions) || ($keys !== null && ! isset($ids[$type]))) {
                continue;
            }

            $class = InventoryMorphs::MAP[$type];
            $query = $class::query()->forOrganization($org)
                ->when($keys !== null, fn ($query) => $query->whereKey($ids[$type]))
                // The translated shelf name includes the equipment section.
                ->when($type === 'shelf', fn ($query) => $query->with('equipmentSection'))
                ->orderBy('id');

            foreach ($query->get() as $parent) {
                $options[] = self::option($parent, $type, InventoryIcons::parent($type));
            }
        }

        return $options;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, list<int>>
     */
    private static function idsByType(array $keys): array
    {
        $ids = [];
        foreach ($keys as $key) {
            $parts = explode(':', $key, 2);
            if (count($parts) === 2) {
                $ids[$parts[0]][] = (int) $parts[1];
            }
        }

        return $ids;
    }

    /** @return array{value:string,label:string,icon:string,disabled:bool} */
    private static function option(Model $parent, string $type, string $icon): array
    {
        $name = $parent->getAttribute('translated_friendly_name') ?: $parent->getAttribute('translated_name') ?: $parent->getAttribute('name') ?: '#'.$parent->getKey();

        return [
            'value' => $type.':'.$parent->getKey(),
            'label' => __('container.parent_'.$type).' · '.$name,
            'icon' => $icon,
            'disabled' => $parent->getAttribute('is_active') === false,
        ];
    }
}
