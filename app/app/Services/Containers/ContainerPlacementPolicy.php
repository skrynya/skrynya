<?php

namespace App\Services\Containers;

use App\Models\Items\Item;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemBundleInventory;
use App\Services\Items\ItemStock;

final class ContainerPlacementPolicy
{
    public static function blockReason(Item $item): ?string
    {
        if ($item->bundle_mode === 'virtual') {
            return 'container.unplaceable_virtual_bundle';
        }
        if ($item->itemType !== null && ! $item->itemType->is_physical) {
            return 'container.unplaceable_nonphysical';
        }
        if ($item->itemType !== null && ! $item->itemType->can_attach_to_storage_locations) {
            return 'container.unplaceable_type';
        }
        if (ItemBundleInventory::personOwned($item)) {
            return 'container.unplaceable_allocated';
        }

        return null;
    }

    public static function hasValidBundleStock(Item $item): bool
    {
        return ! ItemBundleInstances::legacyPlacement($item) && $item->bundleInstances()->count() === (int) $item->total_quantity;
    }

    /** @return numeric-string */
    public static function available(Item $item): string
    {
        return bcsub($item->total_quantity, ItemStock::allocatedFromProjection($item), 4);
    }
}
