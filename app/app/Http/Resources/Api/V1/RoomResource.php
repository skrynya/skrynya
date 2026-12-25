<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Room\Room;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use App\Services\Rooms\RoomFields;
use Illuminate\Http\Request;

/** @mixin Room */
final class RoomResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        /** @var Room $room */
        $room = $this->resource;
        $media = app(InventoryMedia::class);

        return [
            'id' => $room->id, 'organization_id' => $room->organization_id, 'floor_id' => $room->floor_id,
            'room_number' => $room->room_number, 'friendly_name' => $room->friendly_name, 'name' => $room->translated_friendly_name,
            'icon' => $room->icon, 'is_active' => $room->is_active, 'is_default' => $room->is_default,
            'image' => $media->url($room, 'image', api: true), 'image_header' => $media->url($room, 'image_header', api: true),
            ...($this->detail ? [
                'url' => $room->url, 'description' => $room->description, 'translated_description' => $room->translated_description,
                'dimension' => DimensionFields::values($room->dimension),
                'translations' => (object) app(RoomFields::class)->translationValues($room),
                'created_at' => $room->created_at?->toISOString(), 'updated_at' => $room->updated_at?->toISOString(),
            ] : []),
        ];
    }
}
