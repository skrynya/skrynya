<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Organizations\StoreOrganizationRequest;
use App\Http\Requests\Organizations\UpdateOrganizationRequest;
use App\Models\User;
use App\Services\Organizations\OrganizationDetails;
use App\Services\Organizations\OrganizationDirectory;
use App\Services\Organizations\OrganizationPresentation;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationController
{
    public function index(Request $request, OrganizationDirectory $directory): JsonResponse
    {
        Gate::authorize('viewAny', Organization::class);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return response()->json(['organizations' => $directory->paginate((string) ($data['search'] ?? '')), 'canCreate' => Gate::allows('create', Organization::class)]);
    }

    public function memberships(Request $request, OrganizationContext $context): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['data' => $context->memberships($user)->map(fn (Organization $row) => OrganizationPresentation::summary($row))]);
    }

    public function show(Request $request, Organization $organization, OrganizationDetails $details): JsonResponse
    {
        Gate::authorize('view', $organization);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([...$details->read($organization, $user), 'canEdit' => Gate::allows('update', $organization), 'canManageAccess' => $user->hasOrganizationPermission($organization, 'roles.view')]);
    }

    public function store(StoreOrganizationRequest $request, OrganizationWriter $writer): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $organization = $writer->create($user, $request->validated());

        return response()->json(OrganizationPresentation::summary($organization), 201);
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization, OrganizationWriter $writer): JsonResponse
    {
        $writer->update($organization, $request->validated());

        return response()->json(OrganizationPresentation::summary($organization));
    }
}
