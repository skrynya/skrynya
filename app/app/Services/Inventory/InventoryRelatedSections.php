<?php

namespace App\Services\Inventory;

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Services\Directories\EntitySectionSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final class InventoryRelatedSections
{
    private const CAPABILITIES = ['rooms' => 'canViewRooms', 'equipments' => 'canViewEquipments', 'containers' => 'canViewContainers'];

    private const ICONS = ['rooms' => 'house', 'equipments' => 'archive', 'containers' => 'box'];

    public function __construct(private readonly InventoryMedia $media) {}

    /** @return array<string, EntitySectionSource> */
    public function sources(Location|Floor $entity, array $caps, bool $api): array
    {
        $sources = [];
        foreach (self::CAPABILITIES as $relation => $permission) {
            if ($caps[$permission] ?? false) {
                $sources[$relation] = new EntitySectionSource(
                    fn () => $this->query($entity, $relation)->when(! $api && $relation === 'rooms', fn ($query) => $query->withCount($this->visibleStats($caps, ['equipments', 'containers']))),
                    fn (Model $row) => [
                        'id' => $row->id, 'name' => $row->translated_friendly_name, 'icon' => $relation === 'containers' ? null : $row->icon,
                        ...(! $api && $relation === 'rooms' ? ['stats' => $this->stats($row, $caps, ['equipments', 'containers'])] : []),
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

    private function query(Location|Floor $entity, string $relation): Relation
    {
        $query = $entity->{$relation}();
        $related = $query->getRelated();

        return $query->where($related->qualifyColumn('organization_id'), $entity->organization_id)->orderBy($related->qualifyColumn('id'));
    }
}
