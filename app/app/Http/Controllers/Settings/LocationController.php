<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Responses\WorkspaceReturn;
use App\Models\User;
use App\Services\Workspace\LocationContext;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class LocationController extends Controller
{
    public function __invoke(Request $request, OrganizationContext $organizations, LocationContext $locations, WorkspaceReturn $return): RedirectResponse
    {
        $data = $request->validate([
            'organization_id' => ['required', new ShortflakeId],
            'location_id' => ['present', 'nullable', new ShortflakeId],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $organization = $organizations->current($request, $organizations->memberships($user));
        abort_unless($organization !== null && $organization->id === (int) $data['organization_id'], 404);

        $id = isset($data['location_id']) ? (int) $data['location_id'] : null;
        $locations->select($request, $user, $organization, $id);
        Inertia::clearHistory();

        return $return->to($request, $user, $organization, organizationChanged: false);
    }
}
