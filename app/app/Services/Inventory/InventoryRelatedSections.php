<?php

namespace App\Services\Inventory;

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Services\Directories\EntitySectionSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final class InventoryRelatedSections
{
    private const CAPABILITIES = ['rooms' => 'canViewRooms', 'equipments' => 'canViewEquipments', 'containers' => 'canViewContainers', 'items' => 'canViewItems', 'vehicles' => 'canViewVehicles'];

    private const ICONS = ['rooms' => Room::DEFAULT_ICON, 'equipments' => 'archive', 'containers' => 'box', 'items' => 'package', 'vehicles' => 'car'];

    public function __construct(private readonly InventoryMedia $media) {}

    /** @return array<string, EntitySectionSource> */
    public function sources(Location|Floor|Room $entity, array $caps, bool $api): array
    {
        $sources = [];
        foreach (self::CAPABILITIES as $relation => $permission) {
            if (($caps[$permission] ?? false) && method_exists($entity, $relation)) {
                $sources[$relation] = new EntitySectionSource(
                    fn () => $this->query($entity, $relation)->when(! $api && $relation === 'rooms', fn ($query) => $query->withCount($this->visibleStats($caps, ['equipments', 'containers']))),
                    fn (Model $row) => [
                        'id' => $row->id, 'name' => in_array($relation, ['items', 'vehicles'], true) ? $row->translated_name : $row->translated_friendly_name, 'icon' => $relation === 'containers' ? null : $row->icon,
                        ...(! $api && ($row instanceof Room || $row instanceof Container) ? ['isActive' => $row->is_active] : []),
                        ...(! $api && $row instanceof Item ? ['image' => $this->media->url($row, 'image'), 'href' => route('items.show', ['organization' => $row->organization_id, 'item' => $row->id], absolute: false)] : []),
                        ...(! $api && $row instanceof Room ? [
                            'image' => ($entity instanceof Floor || ($caps['canViewFloors'] ?? false)) ? $this->media->url($row, 'image') : null,
                            'href' => ($entity instanceof Floor || ($caps['canViewFloors'] ?? false)) ? route('rooms.show', ['organization' => $entity->organization_id, 'room' => $row->id], absolute: false) : null,
                            'stats' => $this->stats($row, $caps, ['equipments', 'containers']),
                        ] : []),
                    ],
                );
            }
        }
        if ($entity instanceof Location && ($caps['canViewFloors'] ?? false)) {
            $sources['floors'] = new EntitySectionSource(
                fn () => $this->query($entity, 'floors')->withCount($this->visibleStats($caps, $api ? ['rooms'] : ['rooms', 'equipments', 'containers'])),
                fn (Floor $floor) => [
                    'id' => $floor->id, 'name' => $floor->name, 'number' => $floor->floor_number,
                    'roomsCount' => $caps['canViewRooms'] ? $floor->rooms_count : null,
                    'icon' => 'layers',
                    'subtitle' => $caps['canViewRooms'] ? __('floor.rooms').': '.$floor->rooms_count : null,
                    ...(! $api ? ['image' => $this->media->url($floor, 'image'), 'stats' => $this->stats($floor, $caps, ['rooms', 'equipments', 'containers'])] : []),
                    'href' => route(($api ? 'api.v1.' : '').'floors.show', ['organization' => $entity->organization_id, 'floor' => $floor->id], absolute: false),
                ],
            );
        }

        return $sources;
    }

    /** @param  list<string>  $relations  @return list<string> */
    private function visibleStats(array $caps, array $relations): array
    {
        return array_values(array_filter($relations, fn (string $relation) => $caps[self::CAPABILITIES[$relation]] ?? false));
    }

    private function stats(Model $row, array $caps, array $relations): array
    {
        return array_map(fn (string $relation) => [
            'key' => $relation,
            'icon' => self::ICONS[$relation],
            'label' => __('floor.'.$relation),
            'count' => (int) $row->getAttribute($relation.'_count'),
        ], $this->visibleStats($caps, $relations));
    }

    private function query(Location|Floor|Room $entity, string $relation): Relation
    {
        $query = $entity->{$relation}();
        $related = $query->getRelated();

        return $query->where($related->qualifyColumn('organization_id'), $entity->organization_id)->orderBy($related->qualifyColumn('id'));
    }
}
