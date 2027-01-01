<?php

namespace App\Services\Dashboard;

use App\Enums\Items\SerialNumberStatus;
use App\Services\Items\ItemStock;
use Illuminate\Database\Eloquent\Builder;

final class DashboardActivity
{
    private const array ENTITIES = [DashboardEntity::Items, DashboardEntity::Containers, DashboardEntity::Equipment, DashboardEntity::Serials,
        DashboardEntity::Locations, DashboardEntity::Floors, DashboardEntity::Rooms, DashboardEntity::Persons, DashboardEntity::Vehicles, DashboardEntity::Collections];

    /** Latest modification per existing record; this is not a full audit log.
     * @return list<array<string,mixed>>
     */
    public function recent(DashboardScope $scope): array
    {
        $events = [];
        foreach (self::ENTITIES as $entity) {
            if (! $scope->visible($entity) || ($scope->location !== null && ! $entity->spatial())) {
                continue;
            }
            foreach ($scope->query($entity)->whereNotNull('updated_at')->latest('updated_at')->orderByDesc('id')->limit(10)->get() as $row) {
                $updated = $row->getAttribute('updated_at');
                $created = $row->getAttribute('created_at');
                $events[] = ['id' => (int) $row->getKey(), 'entity' => $entity->value, 'name' => $entity->label($row),
                    'action' => $created !== null && $created->equalTo($updated) ? 'created' : 'updated', 'timestamp' => $updated->toIso8601String()];
            }
        }
        usort($events, fn ($a, $b) => [$b['timestamp'], $b['id']] <=> [$a['timestamp'], $a['id']]);

        return array_slice($events, 0, 10);
    }

    /** @return list<array<string,mixed>> */
    public function alerts(DashboardScope $scope): array
    {
        $alerts = [];
        if ($scope->visible(DashboardEntity::Items)) {
            $query = $scope->query(DashboardEntity::Items);
            $alerts[] = ['key' => 'missing_barcode', 'entity' => DashboardEntity::Items->value, 'severity' => 'info', 'count' => (clone $query)->whereNull('ean')->count()];
            if ($scope->location === null) {
                $physical = (clone $query)->where(fn (Builder $q) => $q->whereNull('bundle_mode')->orWhere('bundle_mode', 'physical'));
                $alerts[] = ['key' => 'out_of_stock', 'entity' => DashboardEntity::Items->value, 'severity' => 'warning', 'count' => (clone $physical)->where('total_quantity', 0)->count()];
                if ($scope->visible(DashboardEntity::Rooms) && $scope->visible(DashboardEntity::Containers) && $scope->visible(DashboardEntity::Equipment)
                    && $scope->visible(DashboardEntity::Shelves) && $scope->visible(DashboardEntity::Vehicles) && $scope->visible(DashboardEntity::Persons)) {
                    $unplaced = (clone $physical)->where('total_quantity', '>', 0);
                    foreach (ItemStock::PLACEMENTS as $relation) {
                        $unplaced->doesntHave($relation);
                    }
                    $alerts[] = ['key' => 'unplaced_stock', 'entity' => DashboardEntity::Items->value, 'severity' => 'warning', 'count' => $unplaced->count()];
                }
            }
        }
        if ($scope->visible(DashboardEntity::Serials)) {
            $alerts[] = ['key' => 'serial_maintenance', 'entity' => DashboardEntity::Serials->value, 'severity' => 'warning', 'count' => $scope->query(DashboardEntity::Serials)->where('status', SerialNumberStatus::MAINTENANCE->value)->count()];
        }
        if ($scope->visible(DashboardEntity::Containers)) {
            $alerts[] = ['key' => 'inactive_containers', 'entity' => DashboardEntity::Containers->value, 'severity' => 'info', 'count' => $scope->query(DashboardEntity::Containers)->where('is_active', false)->count()];
        }

        return array_values(array_filter($alerts, fn ($row) => $row['count'] > 0));
    }
}
