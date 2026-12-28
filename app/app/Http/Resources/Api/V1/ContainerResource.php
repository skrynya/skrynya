<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Storage\Container;
use App\Services\Containers\ContainerFields;
use App\Services\Containers\ContainerParents;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use Illuminate\Http\Request;

/** @mixin Container */
final class ContainerResource extends EntityResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $container = $this->resource;
        $media = app(InventoryMedia::class);

        return [
            'id' => $container->id, 'organization_id' => $container->organization_id, 'name' => $container->translated_friendly_name,
            'friendly_name' => $container->friendly_name, 'code' => $container->code, 'is_active' => $container->is_active, 'order_number' => $container->order_number,
            'container_type_id' => $container->container_type_id, 'image' => $media->url($container, 'image', true), 'image_header' => $media->url($container, 'image_header', true),
            ...($this->detail ? [
                'parent' => ContainerParents::current($container), 'dimension' => DimensionFields::values($container->dimension),
                'translations' => (object) app(ContainerFields::class)->translationValues($container),
                'created_at' => $container->created_at?->toISOString(), 'updated_at' => $container->updated_at?->toISOString(),
            ] : []),
        ];
    }
}
