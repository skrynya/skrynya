<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\PermissionNames;
use App\Models\Location\Location;
use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\DashboardReader;
use App\Services\Dashboard\DashboardScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class DashboardController
{
    public function __invoke(Request $request, DashboardReader $reader): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $organization = $user->organizations()->whereKey($request->route('organization'))->firstOrFail();
        $permissions = $user->organizationPermissionSet($organization);
        $data = $request->validate(['location_id' => ['nullable', new ShortflakeId]]);
        $location = null;
        if (isset($data['location_id'])) {
            abort_unless($permissions->allows(PermissionNames::LOCATIONS_VIEW), 403);
            $location = Location::query()->forOrganization($organization)->active()->findOrFail((int) $data['location_id']);
        }

        return response()->json(['data' => $reader->read(new DashboardScope($organization, $permissions, $location), DashboardPeriod::fromRequest($request))]);
    }
}
