<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Relations\LoadedRelationRows;
use App\Models\Storage\Container;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Bounded, authorized snapshots for physical labels, never full model serialization. */
final readonly class StickerContentReader
{
    /**
     * @param  Collection<int, covariant Model>  $rows
     * @return array<array-key,mixed>
     */
    public function read(Collection $rows, string $type, int $org, PermissionSet $permissions, StickerMedia $images): array
    {
        if ($rows->isEmpty() || in_array($type, ['item', 'serial_number'], true)) {
            return [];
        }
        if ($type === 'location' || $type === 'floor') {
            $relation = $type === 'location' ? 'floors' : 'rooms';
            $allowed = StickerTypes::allowed($type === 'location' ? 'floor' : 'room', $permissions);
            if (! $allowed) {
                return [];
            }
            $rows->loadCount([$relation => fn ($q) => $q->where('organization_id', $org)]);
            $rows->load([$relation => fn ($q) => $q->where('organization_id', $org)->orderBy('id')->limit(30)]);

            return $rows->mapWithKeys(fn ($row) => [$row->getKey() => [
                $relation.'_count' => (int) $row->getAttribute($relation.'_count'),
                $relation => $row->getRelation($relation)->map(fn ($child) => $child instanceof Floor
                    ? ['id' => $child->id, 'floor_number' => $child->floor_number, 'friendly_name' => $child->name]
                    : ['id' => $child->id, 'room_number' => $child->room_number, 'friendly_name' => $child->translated_friendly_name])->all(),
            ]])->all();
        }
        if (! in_array($type, ['container', 'equipment', 'shelf', 'room'], true)) {
            return [];
        }
        $result = $this->surfaces($rows, $type, $org, $permissions, $images);
        if ($type === 'equipment' && $permissions->allows(PermissionNames::SHELFS_VIEW)) {
            $rows->load(['equipmentSections' => fn ($q) => $q->where('organization_id', $org)->withCount(['shelfs' => fn ($q) => $q->where('organization_id', $org)])->with(['shelfs' => fn ($q) => $q->where('organization_id', $org)->limit(30)])]);
            $shelves = new Collection($rows->flatMap(fn (Model $row) => LoadedRelationRows::get($row, 'equipmentSections', EquipmentSection::class)->flatMap(fn (EquipmentSection $section) => LoadedRelationRows::get($section, 'shelfs', Shelf::class)))->all());
            $details = $this->surfaces($shelves, 'shelf', $org, $permissions, $images);
            foreach ($rows as $equipment) {
                $children = $equipment->getRelation('equipmentSections')->flatMap(fn ($section) => $section->getRelation('shelfs'));
                $result[$equipment->getKey()]['shelfs_count'] = (int) $equipment->getRelation('equipmentSections')->sum('shelfs_count');
                $result[$equipment->getKey()]['shelfs'] = $children->map(fn (Shelf $shelf) => ['id' => $shelf->id, 'order_position' => $shelf->order_position, ...($details[$shelf->id] ?? [])])->values()->all();
            }
        }

        return $result;
    }

    /**
     * @param  Collection<int, covariant Model>  $rows
     * @return array<array-key,mixed>
     */
    private function surfaces(Collection $rows, string $kind, int $org, PermissionSet $permissions, StickerMedia $images): array
    {
        if ($rows->isEmpty()) {
            return [];
        }
        $canItems = $permissions->allows(PermissionNames::ITEMS_VIEW);
        $containerRelation = $kind === 'container' ? 'children' : 'containers';
        $canContainers = $permissions->allows(PermissionNames::CONTAINERS_VIEW);
        $items = $canItems ? $this->itemSnapshots($rows, $kind, $org, $permissions, $images) : [];
        if ($canContainers) {
            $rows->loadCount([$containerRelation => fn ($q) => $q->where('containers.organization_id', $org)->when($kind !== 'container', fn ($q) => $q->whereNull('parent_container_id'))]);
            $rows->load([$containerRelation => fn ($q) => $q->where('containers.organization_id', $org)->when($kind !== 'container', fn ($q) => $q->whereNull('parent_container_id'))->orderBy('id')->limit(30)]);
        }
        $childItems = $canContainers && $canItems
            ? $this->itemSnapshots(new Collection($rows->flatMap(fn ($row) => LoadedRelationRows::get($row, $containerRelation, Container::class))->unique('id')->values()->all()), 'container', $org, $permissions, $images)
            : [];
        $result = [];
        foreach ($rows as $row) {
            $data = $items[$row->getKey()] ?? [];
            if ($canContainers) {
                $data[$containerRelation.'_count'] = (int) $row->getAttribute($containerRelation.'_count');
                $data[$containerRelation] = $row->getRelation($containerRelation)->map(fn (Container $box) => [
                    'id' => $box->id, 'code' => $box->code, 'friendly_name' => $box->translated_friendly_name,
                    'image' => $images->image($box),
                    ...($childItems[$box->id] ?? []),
                ])->all();
            }
            $result[$row->getKey()] = $data;
        }

        return $result;
    }

    /**
     * @param  Collection<int, covariant Model>  $rows
     * @return array<array-key,mixed>
     */
    private function itemSnapshots(Collection $rows, string $kind, int $org, PermissionSet $permissions, StickerMedia $images): array
    {
        if ($rows->isEmpty()) {
            return [];
        }
        $pivot = 'item_'.$kind;
        $rows->loadCount(['items' => fn ($q) => $q->where('items.organization_id', $org)->where($pivot.'.organization_id', $org)]);
        $rows->load(['items' => fn ($q) => $q->where('items.organization_id', $org)->wherePivot('organization_id', $org)->with('unitOfMeasurement')->orderBy($pivot.'.id')->limit(40)]);
        $serials = collect();
        if ($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW)) {
            $serialIds = $rows->flatMap(fn ($row) => LoadedRelationRows::get($row, 'items', Item::class))->pluck('pivot.serial_number_id')->filter()->unique()->all();
            if ($serialIds !== []) {
                $serials = SerialNumber::query()->where('organization_id', $org)->whereKey($serialIds)->pluck('serial_number', 'id');
            }
        }

        return $rows->mapWithKeys(fn ($row) => [$row->getKey() => [
            'items_count' => (int) $row->getAttribute('items_count'),
            'items' => $row->getRelation('items')->map(function (Item $item) use ($serials, $images): array {
                $placement = $item->getRelation('pivot');

                return [
                    'id' => $placement->id, 'item_id' => $item->id, 'name' => $item->translated_name, 'code' => '#'.$item->id,
                    'ean' => $item->ean?->__toString(), 'serial_number' => $serials->get($placement->serial_number_id),
                    'quantity' => (string) $placement->quantity, 'unit_of_measurement' => $item->unitOfMeasurement?->translated_short_name,
                    'image' => $images->image($item),
                ];
            })->all(),
        ]])->all();
    }
}
