<?php

namespace App\Services\Dashboard;

use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class DashboardMetrics
{
    private const array KPIS = [DashboardEntity::Items, DashboardEntity::Containers, DashboardEntity::Equipment, DashboardEntity::Serials];

    /** @return array<string,mixed> */
    public function read(DashboardScope $scope, DashboardPeriod $period): array
    {
        $counts = $kpis = [];
        foreach (DashboardEntity::cases() as $entity) {
            if (! $scope->visible($entity) || ($scope->location !== null && ! $entity->spatial())) {
                continue;
            }
            $query = $scope->query($entity);
            $count = $query->count();
            $counts[] = ['key' => $entity->value, 'count' => $count];
            if (in_array($entity, self::KPIS, true)) {
                $kpis[] = ['key' => $entity->value, 'count' => $count, ...$this->trend($query, $period), 'details' => $this->details($scope, $entity, $query)];
            }
        }

        return ['counts' => $counts, 'kpis' => $kpis];
    }

    /** @param Builder<Model> $query
     * @return array<string,mixed>
     */
    private function trend(Builder $query, DashboardPeriod $period): array
    {
        $start = $period->start();
        $previousStart = $start->subDays($period->days);
        $days = (clone $query)->where('created_at', '>=', $previousStart)->where('created_at', '<', $period->end->addDay())
            ->selectRaw('created_at::date as day, count(*) as aggregate')->groupByRaw('created_at::date')->toBase()->pluck('aggregate', 'day');
        $series = $previousSeries = [];
        $current = $previous = 0;
        for ($i = 0; $i < $period->days; $i++) {
            $date = $start->addDays($i)->toDateString();
            $value = (int) ($days[$date] ?? 0);
            $series[] = ['date' => $date, 'count' => $value];
            $current += $value;
            $previousDate = $previousStart->addDays($i)->toDateString();
            $previousValue = (int) ($days[$previousDate] ?? 0);
            $previousSeries[] = ['date' => $previousDate, 'count' => $previousValue];
            $previous += $previousValue;
        }

        return ['created' => $current, 'previous_created' => $previous, 'series' => $series, 'previous_series' => $previousSeries];
    }

    /** @param Builder<Model> $query
     * @return list<array{key:string,count:int}>
     */
    private function details(DashboardScope $scope, DashboardEntity $entity, Builder $query): array
    {
        if ($entity === DashboardEntity::Serials) {
            $statuses = (clone $query)->select('status')->selectRaw('count(*) as aggregate')->groupBy('status')->toBase()->pluck('aggregate', 'status');

            return array_map(fn (SerialNumberStatus $status) => ['key' => $status->value, 'count' => (int) ($statuses[$status->value] ?? 0)], SerialNumberStatus::cases());
        }
        if ($entity === DashboardEntity::Containers) {
            $active = (clone $query)->where('is_active', true)->count();
            $result = [['key' => 'active', 'count' => $active]];
            if ($scope->visible(DashboardEntity::Items)) {
                $ownedItems = Item::query()->forOrganization($scope->organization)->select('id');
                $occupied = (clone $query)->where('is_active', true)->whereIn('id', DB::table('item_container')->where('organization_id', $scope->organization->id)->whereIn('item_id', $ownedItems)->select('container_id'))->count();
                $result[] = ['key' => 'occupied', 'count' => $occupied];
            }

            return $result;
        }
        if ($entity === DashboardEntity::Items && $scope->location === null) {
            $physical = (clone $query)->where(fn (Builder $stock) => $stock->whereNull('bundle_mode')->orWhere('bundle_mode', 'physical'));
            $stock = $physical->selectRaw('count(*) filter (where total_quantity > 0) as in_stock, count(*) filter (where total_quantity = 0) as out_of_stock, count(*) filter (where total_quantity < 0) as negative_stock')->toBase()->first();

            return [
                ['key' => 'in_stock', 'count' => (int) ($stock->in_stock ?? 0)],
                ['key' => 'out_of_stock', 'count' => (int) ($stock->out_of_stock ?? 0)],
                ['key' => 'negative_stock', 'count' => (int) ($stock->negative_stock ?? 0)],
                ['key' => 'virtual_bundles', 'count' => (clone $query)->where('bundle_mode', 'virtual')->count()],
            ];
        }
        if ($entity === DashboardEntity::Equipment && $scope->visible(DashboardEntity::Shelves)) {
            return [['key' => 'shelfs', 'count' => $scope->query(DashboardEntity::Shelves)->count()]];
        }

        return [];
    }
}
