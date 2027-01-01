<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\DashboardReader;
use App\Services\Dashboard\DashboardScope;
use App\Services\Workspace\LocationContext;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class DashboardController
{
    public function __invoke(Request $request, OrganizationContext $organizations, LocationContext $locations, DashboardReader $reader): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $organization = $organizations->current($request, $organizations->memberships($user));
        $period = DashboardPeriod::fromRequest($request);
        $report = null;
        if ($organization !== null) {
            $permissions = $user->organizationPermissionSet($organization);
            $location = $locations->current($request, $locations->available($user, $organization, $permissions));
            $report = $reader->read(new DashboardScope($organization, $permissions, $location), $period);
        }

        return Inertia::render('Dashboard', ['report' => $report]);
    }
}
