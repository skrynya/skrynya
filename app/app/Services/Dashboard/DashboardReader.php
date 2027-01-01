<?php

namespace App\Services\Dashboard;

final readonly class DashboardReader
{
    public function __construct(private DashboardMetrics $metrics, private DashboardDistributions $distributions, private DashboardActivity $activity, private DashboardLocations $locations) {}

    /** @return array<string,mixed> */
    public function read(DashboardScope $scope, DashboardPeriod $period): array
    {
        return [
            'location_id' => $scope->location?->id,
            'days' => $period->days,
            'custom_period' => $period->custom,
            'start_date' => $period->start()->toDateString(),
            'end_date' => $period->end->toDateString(),
            ...$this->metrics->read($scope, $period),
            'stock' => $this->distributions->stock($scope),
            'distributions' => $this->distributions->read($scope),
            'locations' => $this->locations->read($scope),
            'recent_activity' => $this->activity->recent($scope),
            'alerts' => $this->activity->alerts($scope),
        ];
    }
}
