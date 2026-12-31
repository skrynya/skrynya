<?php

namespace App\Services\Spatial;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\SerialNumber;
use App\Models\Relations\LoadedRelationRows;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerLink;
use App\Services\Equipment\EquipmentPlacement;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** @phpstan-type PositionRow object{x: float|int|string, z: float|int|string, y_mm: float|int|string, yaw: float|int|string, pitch: float|int|string, revision: string, generation: string} */
final readonly class SpatialContents
{
    public function __construct(private InventoryMedia $media) {}

    /** Batch one authorized surface kind. The renderer is independent of the actual storage model.
     * The API loads only explicit scene membership, with API-scoped media links.
     *
     * @template T of Equipment|Shelf|Container|Room
     *
     * @param Collection<int, T> $surfaces
     * @return array<int, list<array<string,mixed>>> */
    public function readMany(Collection $surfaces, PermissionSet $permissions, bool $api = false): array
    {
        if ($surfaces->isEmpty()) {
            return [];
        }
        $first = $surfaces->firstOrFail();
        $org = $first->organization_id;
        if ($surfaces->contains(fn ($surface) => $surface->organization_id !== $org || $surface::class !== $first::class)) {
            throw new \LogicException('Spatial surface batches must share organization and model type.');
        }
        $kind = match (true) {
            $first instanceof Container => 'container',
            $first instanceof Room => 'room',
            $first instanceof Shelf => 'shelf',
            default => 'equipment',
        };
        $isContainer = $first instanceof Container;
        $isRoom = $first instanceof Room;
        $containerRelation = $isContainer ? 'children' : 'containers';
        $column = 'item_'.$kind.'_id';
        $result = [];
        $canItems = $permissions->allows(PermissionNames::ITEMS_VIEW);
        $canContainers = $permissions->allows(PermissionNames::CONTAINERS_VIEW);
        $canSerials = $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW);
        $canEquipments = $isRoom && $permissions->allows(PermissionNames::EQUIPMENTS_VIEW);
        if ($canItems) {
            $surfaces->load(['items' => fn ($q) => $q->where('items.organization_id', $org)
                ->wherePivot('organization_id', $org)
                ->when($api, fn ($q) => $q->whereIn('item_'.$kind.'.id', $this->includedIds($org, $column)))
                ->orderByPivot('id')]);
        }
        if ($canContainers) {
            $surfaces->load([$containerRelation => fn ($q) => $q->where('containers.organization_id', $org)
                ->when(! $isContainer, fn ($q) => $q->whereNull('parent_container_id'))
                ->when($api, fn ($q) => $q->whereIn('containers.id', $this->includedIds($org, 'container_id')))
                ->orderBy('id')]);
        }
        if ($canEquipments) {
            $surfaces->load(['equipments' => fn ($q) => $q->where('equipments.organization_id', $org)
                ->when($api, fn ($q) => $q->whereIn('equipments.id', $this->includedIds($org, 'equipment_id')))
                ->orderBy('id')]);
        }
        $equipments = $canEquipments ? $surfaces->flatMap(fn ($surface) => LoadedRelationRows::get($surface, 'equipments', Equipment::class)) : collect();
        $equipmentPositions = $this->positions($org, 'equipment_id', array_values($equipments->pluck('id')->map(fn ($id): int => (int) $id)->all()));
        $items = $canItems ? $surfaces->flatMap(fn ($surface) => $surface->items) : collect();
        $containers = $canContainers ? $surfaces->flatMap(fn ($surface) => LoadedRelationRows::get($surface, $containerRelation, Container::class)) : collect();
        $serials = $canItems && $canSerials ? SerialNumber::query()->where('organization_id', $org)->whereKey($items->pluck('pivot.serial_number_id')->filter()->unique()->values()->all())->get()->keyBy('id') : collect();
        $itemPositions = $this->positions($org, $column, array_values($items->pluck('pivot.id')->map(fn ($id): int => (int) $id)->all()));
        $containerPositions = $this->positions($org, 'container_id', array_values($containers->pluck('id')->map(fn ($id): int => (int) $id)->all()));
        foreach ($surfaces as $surface) {
            $objects = [];
            if ($canItems) {
                foreach ($surface->items as $item) {
                    $pivot = $item->getRelation('pivot');
                    if ($api && ! $itemPositions->has($pivot->id)) {
                        continue;
                    }
                    $serial = $serials->get($pivot->serial_number_id);
                    $objects[] = [
                        'key' => 'item_'.$kind.':'.$pivot->id, 'kind' => 'item', 'id' => $item->id, 'placementId' => $pivot->id,
                        'name' => $item->translated_name, 'quantity' => (string) $pivot->quantity,
                        'serial' => $serial?->serial_number, 'serialNumberId' => $serial?->id, 'bundleInstanceId' => $canSerials ? $pivot->bundle_instance_id : null, 'image' => $this->media->url($item, 'image', $api),
                        'href' => route('items.show', ['organization' => $org, 'item' => $item->id], absolute: false),
                        'dimension' => SpatialDimensions::read($serial?->dimension, $item->dimension),
                        'pose' => self::pose($itemPositions->get($pivot->id)), 'included' => $itemPositions->has($pivot->id),
                        'editable' => $permissions->allows(PermissionNames::ITEMS_EDIT) && (($pivot->serial_number_id === null && $pivot->bundle_instance_id === null) || $canSerials),
                        'removable' => ! $isContainer && ! $isRoom && EquipmentPlacement::allowed($permissions, $kind) && (($pivot->serial_number_id === null && $pivot->bundle_instance_id === null) || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT)),
                    ];
                }
            }
            if ($canContainers) {
                foreach ($surface->getRelation($containerRelation) as $container) {
                    if ($api && ! $containerPositions->has($container->id)) {
                        continue;
                    }
                    $objects[] = [
                        'key' => 'container:'.$container->id, 'kind' => 'container', 'id' => $container->id, 'name' => $container->translated_friendly_name,
                        'quantity' => '1', 'serial' => null, 'image' => $this->media->url($container, 'image', $api),
                        'href' => ContainerLink::href($container, query: ($isContainer || $isRoom) && SpatialDimensions::complete($container->dimension) !== null ? ['section' => 'layout'] : []), 'dimension' => SpatialDimensions::read($container->dimension),
                        'pose' => self::pose($containerPositions->get($container->id)), 'included' => $containerPositions->has($container->id), 'editable' => $permissions->allows(PermissionNames::CONTAINERS_EDIT), 'removable' => false,
                    ];
                }
            }
            if ($canEquipments) {
                foreach ($surface->getRelation('equipments') as $equipment) {
                    if ($api && ! $equipmentPositions->has($equipment->id)) {
                        continue;
                    }
                    $objects[] = [
                        'key' => 'equipment:'.$equipment->id, 'kind' => 'equipment', 'id' => $equipment->id, 'name' => $equipment->translated_friendly_name,
                        'quantity' => '1', 'serial' => null, 'image' => $this->media->url($equipment, 'image', $api),
                        'href' => route('equipments.show', ['organization' => $org, 'equipment' => $equipment->id, 'section' => 'layout'], absolute: false),
                        'dimension' => SpatialDimensions::read($equipment->dimension),
                        'pose' => self::pose($equipmentPositions->get($equipment->id)), 'included' => $equipmentPositions->has($equipment->id),
                        'editable' => $permissions->allows(PermissionNames::EQUIPMENTS_EDIT), 'removable' => false,
                    ];
                }
            }
            $result[$surface->id] = $objects;
        }

        return $result;
    }

    private function includedIds(int $org, string $column): Builder
    {
        return DB::table('layout_positions')->where('organization_id', $org)->whereNotNull($column)->select($column);
    }

    /**
     * @param  list<int>  $ids
     * @return \Illuminate\Support\Collection<array-key, PositionRow>
     */
    private function positions(int $org, string $column, array $ids): \Illuminate\Support\Collection
    {
        /** @var \Illuminate\Support\Collection<array-key, PositionRow> $rows */
        $rows = $ids === [] ? collect() : DB::table('layout_positions')->where('organization_id', $org)->whereIn($column, $ids)->get()->keyBy($column);

        return $rows;
    }

    /**
     * @param  PositionRow|null  $row
     * @return array<string,mixed>|null
     */
    private static function pose(?object $row): ?array
    {
        if ($row === null) {
            return null;
        }

        return ['x' => $row->x, 'z' => $row->z, 'yaw' => $row->yaw, 'yMm' => $row->y_mm, 'pitch' => $row->pitch, 'revision' => $row->revision, 'generation' => $row->generation];
    }
}
