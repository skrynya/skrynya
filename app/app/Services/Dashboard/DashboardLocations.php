<?php

namespace App\Services\Dashboard;

use App\Models\Location\Location;

final class DashboardLocations
{
    /** @return list<array<string,mixed>> */
    public function read(DashboardScope $scope): array
    {
        if (! $scope->visible(DashboardEntity::Locations)) {
            return [];
        }

        $query = Location::query()->forOrganization($scope->organization)->when($scope->location !== null, fn ($q) => $q->whereKey($scope->location?->id));
        $relations = [];
        foreach (['floors' => DashboardEntity::Floors, 'rooms' => DashboardEntity::Rooms] as $relation => $entity) {
            if ($scope->visible($entity)) {
                $relations[$relation] = fn ($q) => $q->where((new ($entity->model()))->qualifyColumn('organization_id'), $scope->organization->id);
            }
        }
        // Directly attached equipment and containers are clearly distinguished from descendants.
        foreach (['equipments' => DashboardEntity::Equipment, 'containers' => DashboardEntity::Containers] as $relation => $entity) {
            if ($scope->visible($entity)) {
                $relations[$relation.' as direct_'.$relation.'_count'] = fn ($q) => $q->where((new ($entity->model()))->qualifyColumn('organization_id'), $scope->organization->id);
            }
        }
        $rows = $query->select(['id', 'organization_id', 'name', 'code', 'icon', 'translations', 'is_active'])->withCount($relations)->orderByTranslation('name')->orderBy('id')->limit(12)->get();

        return array_values($rows->map(function (Location $row): array {
            $counts = [];
            foreach (['floors', 'rooms', 'direct_equipments', 'direct_containers'] as $key) {
                if ($row->getAttribute($key.'_count') !== null) {
                    $counts[] = ['key' => $key, 'count' => (int) $row->getAttribute($key.'_count')];
                }
            }

            return ['id' => $row->id, 'name' => $row->translated_name, 'code' => $row->code, 'icon' => $row->icon, 'active' => $row->is_active, 'counts' => $counts];
        })->all());
    }
}
