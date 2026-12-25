<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Responses\WorkspaceReturn;
use App\Models\User;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class OrganizationController extends Controller
{
    public function __invoke(Request $request, OrganizationContext $organizations, WorkspaceReturn $return): RedirectResponse
    {
        $data = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $organization = $organizations->select($request, $user, (int) $data['organization_id']);

        Inertia::clearHistory();

        return $return->to($request, $user, $organization, organizationChanged: true);
    }
}
