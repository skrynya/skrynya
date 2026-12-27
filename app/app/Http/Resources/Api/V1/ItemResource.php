<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Items\Item;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemFields;
use App\Services\Items\ItemReferences;
use App\Services\Measurements\DimensionFields;
use Illuminate\Http\Request;

final class ItemResource extends EntityResource
{
    /** @return array<string,mixed> */
    public function toArray(Request $request): array
    {
        /** @var Item $item */
        $item = $this->resource;
        $media = app(InventoryMedia::class);

        return [
            'id' => $item->id, 'organization_id' => $item->organization_id, 'name' => $item->translated_name,
            'icon' => $item->icon, 'ean' => $item->ean?->__toString(), 'total_quantity' => $item->displayedQuantity(), 'bundle_mode' => $item->bundle_mode, 'variant_group_id' => $item->variant_group_id,
            'image' => $media->url($item, 'image', true), 'image_header' => $media->url($item, 'image_header', true),
            'brand_id' => $item->brand_id, 'item_type_id' => $item->item_type_id,
            'country_id' => $item->country_id, 'unit_of_measurement_id' => $item->unit_of_measurement_id,
            ...($this->detail ? [
                'base_name' => $item->name, 'description' => $item->description, 'translated_description' => $item->translated_description,
                'dimension' => DimensionFields::values($item->dimension), 'expires_at' => $item->expires_at, 'batch_number' => $item->batch_number,
                'translations' => (object) app(ItemFields::class)->translationValues($item),
                ...ItemReferences::ids($item),
            ] : []),
        ];
    }
}
