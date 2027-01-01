<?php

namespace App\Services\Dashboard;

use App\Authorization\PermissionSet;
use App\Models\Location\Location;
use App\Models\Storage\Container;
use App\Models\Storage\EquipmentSection;
use App\Services\Containers\ContainerLocationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class DashboardScope
{
    private const array PLACEMENTS = [
        'room' => [DashboardEntity::Rooms, 'item_room', 'room_id'],
        'equipment' => [DashboardEntity::Equipment, 'item_equipment', 'equipment_id'],
        'shelf' => [DashboardEntity::Shelves, 'item_shelf', 'shelf_id'],
        'container' => [DashboardEntity::Containers, 'item_container', 'container_id'],
        'vehicle' => [DashboardEntity::Vehicles, 'item_vehicle', 'vehicle_id'],
    ];

    public function __construct(public Organization $organization, public PermissionSet $permissions, public ?Location $location) {}

    public function visible(DashboardEntity $entity): bool
    {
        return $entity->visible($this->permissions);
    }

    /** @return Builder<Model> */
    public function query(DashboardEntity $entity): Builder
    {
        $model = $entity->model();
        $query = $model::query()->where('organization_id', $this->organization->id);
        abort_unless($this->visible($entity), 403);
        if ($this->location === null || ! $entity->spatial()) {
            return $query;
        }

        return match ($entity) {
            DashboardEntity::Locations => $query->whereKey($this->location->id),
            DashboardEntity::Floors => $query->where('location_id', $this->location->id),
            DashboardEntity::Rooms => $query->whereIn('floor_id', $this->ids(DashboardEntity::Floors)),
            DashboardEntity::Equipment => $this->equipment($query),
            DashboardEntity::Shelves => $query->whereIn('equipment_section_id', EquipmentSection::query()->forOrganization($this->organization)->whereIn('equipment_id', $this->ids(DashboardEntity::Equipment))->select('id')),
            DashboardEntity::Containers => $query->whereIn('id', $this->containerIds()),
            DashboardEntity::Vehicles => $this->visible(DashboardEntity::Rooms) ? $query->whereIn('room_id', $this->ids(DashboardEntity::Rooms)) : $query->whereRaw('false'),
            DashboardEntity::Items => $this->items($query),
            DashboardEntity::Serials => $this->serials($query),
            default => $query,
        };
    }

    private function ids(DashboardEntity $entity): QueryBuilder
    {
        return $this->query($entity)->select('id')->toBase();
    }

    /** @param Builder<Model> $query
     * @return Builder<Model>
     */
    private function equipment(Builder $query): Builder
    {
        return $query->where(function (Builder $parents): void {
            $parents->where('parent_type', 'location')->where('parent_id', $this->location?->id);
            foreach (['floor' => DashboardEntity::Floors, 'room' => DashboardEntity::Rooms] as $kind => $entity) {
                if ($this->visible($entity)) {
                    $parents->orWhere(fn (Builder $branch) => $branch->where('parent_type', $kind)->whereIn('parent_id', $this->ids($entity)));
                }
            }
        });
    }

    private function containerIds(): QueryBuilder
    {
        $parents = ['location'];
        foreach (['floor' => DashboardEntity::Floors, 'room' => DashboardEntity::Rooms, 'equipment' => DashboardEntity::Equipment, 'shelf' => DashboardEntity::Shelves, 'vehicle' => DashboardEntity::Vehicles] as $kind => $entity) {
            if ($this->visible($entity) && ($kind !== 'vehicle' || $this->visible(DashboardEntity::Rooms))) {
                $parents[] = $kind;
            }
        }
        $query = Container::query()->forOrganization($this->organization)->select('containers.id');
        ContainerLocationScope::apply($query, $this->organization, (int) $this->location?->id, $parents);

        return $query->toBase();
    }

    /** Sum only the physical quantities at visible destinations in this location. */
    public function placedQuantities(): ?QueryBuilder
    {
        if ($this->location === null) {
            return null;
        }
        $placements = null;
        foreach (self::PLACEMENTS as [$entity, $table, $column]) {
            if (! $this->visible($entity)) {
                continue;
            }
            $branch = DB::table($table)->where('organization_id', $this->organization->id)
                ->whereIn($column, $this->ids($entity))->select(['item_id', 'quantity']);
            if ($placements === null) {
                $placements = $branch;
            } else {
                $placements->unionAll($branch);
            }
        }

        return $placements;
    }

    /** @param Builder<Model> $query
     * @return Builder<Model>
     */
    private function items(Builder $query): Builder
    {
        return $query->where(function (Builder $matches): void {
            $matches->whereRaw('false');
            foreach (self::PLACEMENTS as [$entity, $table, $column]) {
                if ($this->visible($entity)) {
                    $matches->orWhereIn('id', DB::table($table)->where('organization_id', $this->organization->id)->whereIn($column, $this->ids($entity))->select('item_id'));
                }
            }
        });
    }

    /** @param Builder<Model> $query
     * @return Builder<Model>
     */
    private function serials(Builder $query): Builder
    {
        return $query->where(function (Builder $matches): void {
            $matches->where('location_type', 'location')->where('location_id', $this->location?->id);
            $entities = ['floor' => DashboardEntity::Floors, ...array_map(fn (array $placement) => $placement[0], self::PLACEMENTS)];
            foreach ($entities as $kind => $entity) {
                if ($this->visible($entity)) {
                    $matches->orWhere(fn (Builder $branch) => $branch->where('location_type', $kind)->whereIn('location_id', $this->ids($entity)));
                }
            }
        });
    }
}
