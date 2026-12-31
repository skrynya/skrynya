<?php

namespace App\Services\Vehicles;

use App\Models\Items\Item;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use App\Services\Containers\ContainerLink;
use App\Services\Directories\EntitySectionSource;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Model;

final readonly class VehicleContents
{
    public function __construct(private InventoryMedia $media) {}

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,EntitySectionSource>
     */
    public function sources(Vehicle $vehicle, array $caps, bool $api = false): array
    {
        $sources = [];
        if ($caps['canViewItems']) {
            $sources['items'] = new EntitySectionSource(
                fn () => $vehicle->items()->wherePivot('organization_id', $vehicle->organization_id)->where('items.organization_id', $vehicle->organization_id)->orderByPivot('id'),
                function (Model $item) use ($api, $vehicle): array {
                    assert($item instanceof Item);

                    return $api
                    ? ['id' => $item->id, 'name' => $item->translated_name, 'quantity' => (string) $item->getRelation('pivot')->quantity]
                    : ['id' => $item->getRelation('pivot')->id, 'name' => $item->translated_name, 'icon' => $item->icon ?: 'package', 'image' => $this->media->url($item, 'image'), 'subtitle' => __('vehicle.quantity').': '.$item->getRelation('pivot')->quantity,
                        'href' => route('items.show', [$vehicle->organization_id, $item->id], absolute: false)];
                },
            );
        }
        if ($caps['canViewContainers']) {
            $sources['containers'] = new EntitySectionSource(
                fn () => $vehicle->containers()->orderBy('id'),
                function (Model $container) use ($api): array {
                    assert($container instanceof Container);

                    return $api
                    ? ['id' => $container->id, 'name' => $container->translated_friendly_name, 'code' => $container->code]
                    : ['id' => $container->id, 'name' => $container->translated_friendly_name, 'icon' => 'box', 'image' => $this->media->url($container, 'image'), 'subtitle' => $container->code, 'href' => ContainerLink::href($container)];
                },
            );
        }

        return $sources;
    }
}
