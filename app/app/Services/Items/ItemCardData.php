<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Services\Inventory\InventoryMedia;

final class ItemCardData
{
    /** @return array<string, mixed> */
    public static function present(Item $item, PermissionSet $permissions, InventoryMedia $media): array
    {
        $brand = $permissions->allows(PermissionNames::BRANDS_VIEW) && $item->relationLoaded('brand') ? $item->brand : null;

        return [
            'id' => $item->id, 'organizationId' => $item->organization_id, 'name' => $item->translated_name, 'description' => $item->translated_description,
            'icon' => $item->icon, 'image' => $media->url($item, 'image'), 'imageHeader' => $media->url($item, 'image_header'),
            'ean' => $item->ean?->__toString(), 'quantity' => $item->displayedQuantity(),
            'bundleMode' => $item->bundle_mode, 'variantGroupId' => $item->variant_group_id,
            'brand' => $brand?->translated_name,
            'brandAvatar' => $brand ? ['icon' => $brand->icon, 'color' => $brand->color, 'image' => $media->url($brand, 'image')] : null,
            'itemType' => $permissions->allows(PermissionNames::ITEM_TYPES_VIEW) && $item->relationLoaded('itemType') ? $item->itemType?->translated_name : null,
            'unit' => $item->relationLoaded('unitOfMeasurement') ? $item->unitOfMeasurement?->translated_name : null,
            'href' => route('items.show', ['organization' => $item->organization_id, 'item' => $item->id], absolute: false),
        ];
    }
}
