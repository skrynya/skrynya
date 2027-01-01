<?php

namespace App\Services\Dashboard;

use App\Models\General\UnitOfMeasurement;
use Illuminate\Support\Facades\DB;

final class DashboardDistributions
{
    /** @return list<array<string,mixed>> */
    public function read(DashboardScope $scope): array
    {
        $groups = [];
        foreach ([
            [DashboardEntity::Items, DashboardEntity::ItemTypes, 'item_type_id'],
            [DashboardEntity::Items, DashboardEntity::Brands, 'brand_id'],
            [DashboardEntity::Containers, DashboardEntity::ContainerTypes, 'container_type_id'],
            [DashboardEntity::Equipment, DashboardEntity::EquipmentTypes, 'equipment_type_id'],
        ] as [$entity, $type, $foreignKey]) {
            if ($scope->visible($entity) && $scope->visible($type)) {
                $counts = $scope->query($entity)->whereNotNull($foreignKey)->select($foreignKey)->selectRaw('count(*) as aggregate')
                    ->groupBy($foreignKey)->orderByDesc('aggregate')->orderBy($foreignKey)->limit(10)->toBase()->pluck('aggregate', $foreignKey)->all();
                $groups[] = ['key' => $type->value, 'rows' => $this->rows($scope, $type, $counts)];
            }
        }
        foreach ([
            [DashboardEntity::Categories, 'item_category_pivot', 'category_id'],
            [DashboardEntity::Tags, 'item_tag_pivot', 'tag_id'],
        ] as [$entity, $table, $foreignKey]) {
            if (! $scope->visible(DashboardEntity::Items) || ! $scope->visible($entity)) {
                continue;
            }
            $counts = DB::table($table)->where('organization_id', $scope->organization->id)
                ->whereIn('item_id', $scope->query(DashboardEntity::Items)->select('id')->toBase())
                ->whereIn($foreignKey, $scope->query($entity)->select('id')->toBase())
                ->select($foreignKey)->selectRaw('count(distinct item_id) as aggregate')->groupBy($foreignKey)->orderByDesc('aggregate')->orderBy($foreignKey)
                ->limit(10)->pluck('aggregate', $foreignKey)->all();
            $groups[] = ['key' => $entity->value, 'rows' => $this->rows($scope, $entity, $counts)];
        }

        return $groups;
    }

    /** @param array<int|string,mixed> $counts
     * @return list<array{id:int,name:string,count:int,color:?string}>
     */
    private function rows(DashboardScope $scope, DashboardEntity $entity, array $counts): array
    {
        $rows = $scope->query($entity)->whereKey(array_keys($counts))->get()->keyBy('id');
        $result = [];
        foreach ($counts as $id => $count) {
            if ($row = $rows->get($id)) {
                $result[] = ['id' => (int) $id, 'name' => $entity->label($row), 'count' => (int) $count, 'color' => $row->getAttribute('color')];
            }
        }

        return $result;
    }

    /** Actual stored stock, kept in separate measurement units, not an invalid sum of different units.
     * @return list<array{unit_id:?int,unit:?string,quantity:string}>
     */
    public function stock(DashboardScope $scope): array
    {
        if (! $scope->visible(DashboardEntity::Items)) {
            return [];
        }
        $query = $scope->query(DashboardEntity::Items)->where(fn ($query) => $query->whereNull('bundle_mode')->orWhere('bundle_mode', 'physical'));
        if ($scope->location !== null) {
            $placements = $scope->placedQuantities();
            if ($placements === null) {
                return [];
            }
            $query->joinSub($placements, 'dashboard_stock', 'items.id', '=', 'dashboard_stock.item_id')->selectRaw('sum(dashboard_stock.quantity) as quantity');
            $query->where('items.organization_id', $scope->organization->id);
        } else {
            $query->selectRaw('sum(total_quantity) as quantity');
        }
        $quantities = $query->addSelect('unit_of_measurement_id')->groupBy('unit_of_measurement_id')->orderBy('unit_of_measurement_id')->toBase()->get();
        $units = UnitOfMeasurement::query()->whereKey($quantities->pluck('unit_of_measurement_id')->filter()->all())->get()->keyBy('id');

        return array_values($quantities->map(fn ($row) => ['unit_id' => $row->unit_of_measurement_id === null ? null : (int) $row->unit_of_measurement_id,
            'unit' => $units->get($row->unit_of_measurement_id)?->translated_name, 'quantity' => (string) $row->quantity])->all());
    }
}
