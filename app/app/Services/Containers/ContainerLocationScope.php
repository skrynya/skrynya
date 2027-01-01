<?php

namespace App\Services\Containers;

use App\Models\Floor\Floor;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use LogicException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Tpetry\PostgresqlEnhanced\Query\Builder as PostgresBuilder;

final class ContainerLocationScope
{
    /** @param Builder<Container> $query
     * @param  list<string>|null  $allowedParents
     */
    public static function apply(Builder $query, Organization $org, int $location, ?array $allowedParents = null): void
    {
        $roots = self::roots($org, $location, $allowedParents);
        $children = Container::query()->forOrganization($org)->join('location_containers', 'location_containers.id', '=', 'containers.parent_container_id')->select('containers.id');
        // UNION over stable IDs keeps traversal cycle-safe.
        $roots->union($children->toBase());
        $base = $query->getQuery();
        if (! $base instanceof PostgresBuilder) {
            throw new LogicException('Container location scope requires PostgreSQL Enhanced.');
        }
        $base->withExpression('location_containers', $roots->toBase(), ['recursive' => true]);
        $query->whereIn('containers.id', fn ($ids) => $ids->from('location_containers')->select('id'));
    }

    /** @param list<string>|null $allowedParents
     * @return Builder<Container>
     */
    private static function roots(Organization $org, int $location, ?array $allowedParents): Builder
    {
        $floors = Floor::query()->forOrganization($org)->where('location_id', $location)->select('id')->toBase();
        $rooms = Room::query()->forOrganization($org)->whereIn('floor_id', $floors)->select('id')->toBase();
        $parents = ['location' => [$location], 'floor' => $floors, 'room' => $rooms];

        if ($allowedParents !== null) {
            $parents = array_intersect_key($parents, array_flip($allowedParents));
        }
        $equipment = self::whereParents(Equipment::query()->forOrganization($org), $parents)->select('id')->toBase();
        $sections = EquipmentSection::query()->forOrganization($org)->whereIn('equipment_id', $equipment)->select('id')->toBase();
        $shelves = Shelf::query()->forOrganization($org)->whereIn('equipment_section_id', $sections)->select('id')->toBase();
        $vehicles = Vehicle::query()->forOrganization($org)->whereIn('room_id', $rooms)->select('id')->toBase();

        $roots = [...$parents, 'equipment' => $equipment, 'shelf' => $shelves, 'vehicle' => $vehicles];
        if ($allowedParents !== null) {
            $roots = array_intersect_key($roots, array_flip($allowedParents));
        }

        return self::whereParents(Container::query()->forOrganization($org)->whereNull('parent_container_id'), $roots)->select('containers.id');
    }

    /**
     * Keep every polymorphic type paired with its own authorized IDs.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, list<int>|QueryBuilder>  $parents
     * @return Builder<TModel>
     */
    private static function whereParents(Builder $query, array $parents): Builder
    {
        return $query->where(function (Builder $matching) use ($parents): void {
            foreach ($parents as $type => $ids) {
                $matching->orWhere(fn (Builder $parent) => $parent->where('parent_type', $type)->whereIn('parent_id', $ids));
            }
        });
    }
}
