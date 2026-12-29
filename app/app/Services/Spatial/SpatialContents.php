<?php

namespace App\Services\Spatial;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerLink;
use App\Services\Equipment\EquipmentPlacement;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class SpatialContents
{
    public function __construct(private InventoryMedia $media) {}

    /** Batch one authorized surface kind. The renderer is independent of the actual storage model.
     * @param Collection<int, Equipment>|Collection<int, Shelf> $surfaces
     * @return array<int, list<array<string,mixed>>> */
    public function readMany(Collection $surfaces, PermissionSet $permissions): array
    {
        if ($surfaces->isEmpty()) {
            return [];
        }
        $first = $surfaces->firstOrFail();
        $org = $first->organization_id;
        if ($surfaces->contains(fn ($surface) => $surface->organization_id !== $org || $surface::class !== $first::class)) {
            throw new \LogicException('Spatial surface batches must share organization and model type.');
        }
        $kind = $first instanceof Shelf ? 'shelf' : 'equipment';
        $column = 'item_'.$kind.'_id';
        $result = [];
        $canItems = $permissions->allows(PermissionNames::ITEMS_VIEW);
        $canContainers = $permissions->allows(PermissionNames::CONTAINERS_VIEW);
        $canSerials = $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW);
        if ($canItems) {
            $surfaces->load(['items' => fn ($q) => $q->where('items.organization_id', $org)->wherePivot('organization_id', $org)->orderByPivot('id')]);
        }
        if ($canContainers) {
            $surfaces->load(['containers' => fn ($q) => $q->where('containers.organization_id', $org)->whereNull('parent_container_id')->orderBy('id')]);
        }
        $items = $canItems ? $surfaces->flatMap(fn ($surface) => $surface->items) : collect();
        $containers = $canContainers ? $surfaces->flatMap(fn ($surface) => $surface->containers) : collect();
        $serials = $canItems && $canSerials ? SerialNumber::query()->where('organization_id', $org)->whereKey($items->pluck('pivot.serial_number_id')->filter()->unique()->values()->all())->get()->keyBy('id') : collect();
        $itemPositions = $this->positions($org, $column, $items->pluck('pivot.id')->all());
        $containerPositions = $this->positions($org, 'container_id', $containers->pluck('id')->all());
        foreach ($surfaces as $surface) {
            $objects = [];
            if ($canItems) {
                foreach ($surface->items as $item) {
                    $pivot = $item->getRelation('pivot');
                    $serial = $serials->get($pivot->serial_number_id);
                    $objects[] = [
                        'key' => 'item_'.$kind.':'.$pivot->id, 'kind' => 'item',
                        'name' => $item->translated_name, 'quantity' => (string) $pivot->quantity,
                        'serial' => $serial?->serial_number, 'bundleInstanceId' => $canSerials ? $pivot->bundle_instance_id : null, 'image' => $this->media->url($item, 'image'),
                        'href' => route('items.show', ['organization' => $org, 'item' => $item->id], absolute: false),
                        'dimension' => SpatialDimensions::read($serial?->dimension, $item->dimension),
                        'pose' => self::pose($itemPositions->get($pivot->id)),
                        'editable' => $permissions->allows(PermissionNames::ITEMS_EDIT) && (($pivot->serial_number_id === null && $pivot->bundle_instance_id === null) || $canSerials),
                        'removable' => EquipmentPlacement::allowed($permissions, $kind) && (($pivot->serial_number_id === null && $pivot->bundle_instance_id === null) || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT)),
                    ];
                }
            }
            if ($canContainers) {
                foreach ($surface->containers as $container) {
                    $objects[] = [
                        'key' => 'container:'.$container->id, 'kind' => 'container', 'name' => $container->translated_friendly_name,
                        'quantity' => '1', 'serial' => null, 'image' => $this->media->url($container, 'image'),
                        'href' => ContainerLink::href($container), 'dimension' => SpatialDimensions::read($container->dimension),
                        'pose' => self::pose($containerPositions->get($container->id)), 'editable' => $permissions->allows(PermissionNames::CONTAINERS_EDIT), 'removable' => false,
                    ];
                }
            }
            $result[$surface->id] = $objects;
        }

        return $result;
    }

    private function positions(int $org, string $column, array $ids): \Illuminate\Support\Collection
    {
        return $ids === [] ? collect() : DB::table('layout_positions')->where('organization_id', $org)->whereIn($column, $ids)->get()->keyBy($column);
    }

    private static function pose(?object $row): ?array
    {
        if ($row === null) {
            return null;
        }

        return ['x' => $row->x, 'z' => $row->z, 'yaw' => $row->yaw, 'yMm' => $row->y_mm, 'pitch' => $row->pitch, 'revision' => $row->revision, 'generation' => $row->generation];
    }
}
