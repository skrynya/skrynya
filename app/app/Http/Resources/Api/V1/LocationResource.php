<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Location\Location;
use App\Services\Inventory\InventoryMedia;
use App\Services\Locations\LocationFields;
use Illuminate\Http\Request;

/** @mixin Location */
final class LocationResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        /** @var Location $location */
        $location = $this->resource;
        $media = app(InventoryMedia::class);

        return [
            'id' => $location->id, 'organization_id' => $location->organization_id,
            'name' => $location->name, 'translated_name' => $location->translated_name,
            'code' => $location->code, 'type' => $location->type->value, 'icon' => $location->icon,
            'location' => $location->location, 'is_active' => $location->is_active,
            'image' => $media->url($location, 'image', api: true),
            'image_header' => $media->url($location, 'image_header', api: true),
            ...($this->detail ? [
                'description' => $location->description, 'translated_description' => $location->translated_description,
                'translations' => (object) app(LocationFields::class)->translationValues($location),
                'created_at' => $location->created_at?->toISOString(), 'updated_at' => $location->updated_at?->toISOString(),
            ] : []),
        ];
    }
}
