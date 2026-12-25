<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Floor\Floor;
use App\Services\Floors\FloorTranslations;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\Request;

/** @mixin Floor */
final class FloorResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        /** @var Floor $floor */
        $floor = $this->resource;
        $media = app(InventoryMedia::class);

        return [
            'id' => $floor->id, 'organization_id' => $floor->organization_id, 'location_id' => $floor->location_id,
            'floor_number' => $floor->floor_number, 'display_label' => $floor->display_label, 'name' => $floor->name,
            'image' => $media->url($floor, 'image', api: true), 'image_header' => $media->url($floor, 'image_header', api: true),
            ...($this->detail ? [
                'translations' => (object) app(FloorTranslations::class)->values($floor),
                'created_at' => $floor->created_at?->toISOString(), 'updated_at' => $floor->updated_at?->toISOString(),
            ] : []),
        ];
    }
}
