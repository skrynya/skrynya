<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\PermissionNames;
use App\Http\Requests\Organizations\StoreOrganizationRequest;
use App\Http\Requests\Organizations\UpdateOrganizationRequest;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Resources\Api\V1\OrganizationResource;
use App\Http\Responses\ApiPagination;
use App\Models\User;
use App\Services\Organizations\OrganizationPresentation;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Organization::class);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = (string) ($data['search'] ?? '');
        $page = Organization::query()->when($search !== '', fn ($query) => $query->whereLike('name', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Organization $row) => EntityResource::present($row, resourceClass: OrganizationResource::class));

        return response()->json([...ApiPagination::format($page), 'capabilities' => ['canCreate' => Gate::allows('create', Organization::class)]]);
    }

    public function memberships(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $page = $user->organizations()->orderBy('organizations.id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Organization $row) => EntityResource::present($row, resourceClass: OrganizationResource::class));

        return response()->json(ApiPagination::format($page));
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        Gate::authorize('view', $organization);

        return $this->detail($request, $organization);
    }

    public function store(StoreOrganizationRequest $request, OrganizationWriter $writer): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $organization = $writer->create($user, $request->validated());

        return $this->detail($request, $organization, 201);
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization, OrganizationWriter $writer): JsonResponse
    {
        $writer->update($organization, $request->validated());

        return $this->detail($request, $organization);
    }

    public function media(Request $request, Organization $organization, string $field): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless(Gate::allows('view', $organization) || $user->organizations()->whereKey($organization->id)->exists(), 404);
        $value = OrganizationPresentation::image($organization, $field);
        $bytes = $value === null ? false : base64_decode(substr($value, strlen('data:image/png;base64,')), true);
        abort_unless(is_string($bytes) && str_starts_with($bytes, "\x89PNG\r\n\x1a\n"), 404);

        return response($bytes, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function detail(Request $request, Organization $organization, int $status = 200): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $permissions = $user->organizationPermissionSet($organization);

        return response()->json(['data' => EntityResource::present($organization, detail: true, resourceClass: OrganizationResource::class), 'capabilities' => [
            'canViewLocations' => $permissions->allows(PermissionNames::LOCATIONS_VIEW),
            'canEdit' => Gate::allows('update', $organization),
            'canManageAccess' => $permissions->allows(PermissionNames::ROLES_VIEW),
        ]], $status);
    }
}
