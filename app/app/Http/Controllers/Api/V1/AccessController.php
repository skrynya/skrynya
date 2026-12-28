<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\AccessScope;
use App\Authorization\AccessWriter;
use App\Authorization\ApiAccessDirectory;
use App\Authorization\PermissionNames;
use App\Http\Requests\Access\CreateUserRequest;
use App\Http\Requests\Access\GrantsRequest;
use App\Http\Requests\Access\RoleRequest;
use App\Http\Responses\ApiPagination;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

final class AccessController
{
    public function users(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'users');
    }

    public function roles(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'roles');
    }

    public function permissions(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'permissions');
    }

    public function storeRole(RoleRequest $request, AccessWriter $writer): JsonResponse
    {
        $row = $writer->role($this->writeScope($request), null, $request->validated());

        return response()->json(['data' => ['id' => $row->getKey()]], 201);
    }

    public function updateRole(RoleRequest $request, AccessWriter $writer): Response
    {
        $writer->role($this->writeScope($request), (int) $request->route('role'), $request->validated());

        return response()->noContent();
    }

    public function destroyRole(Request $request, AccessWriter $writer): Response
    {
        $writer->deleteRole($this->writeScope($request), (int) $request->route('role'));

        return response()->noContent();
    }

    public function storeUser(CreateUserRequest $request, AccessWriter $writer): JsonResponse
    {
        $row = $writer->createUser($this->writeScope($request), $request->validated());

        return response()->json(['data' => ['id' => $row->getKey()]], 201);
    }

    public function storeMember(GrantsRequest $request, AccessWriter $writer): JsonResponse
    {
        $row = $writer->addMember($this->writeScope($request), (string) $request->validated('email'), $request->validated());

        return response()->json(['data' => ['id' => $row->getKey()]], 201);
    }

    public function updateGrants(GrantsRequest $request, AccessWriter $writer): Response
    {
        $writer->user($this->writeScope($request), (int) $request->route('user'), $request->validated());

        return response()->noContent();
    }

    public function showUser(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->show($request, $directory, 'users', (int) $request->route('user'));
    }

    public function showRole(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->show($request, $directory, 'roles', (int) $request->route('role'));
    }

    public function showPermission(Request $request, ApiAccessDirectory $directory): JsonResponse
    {
        return $this->show($request, $directory, 'permissions', (int) $request->route('permission'));
    }

    private function index(Request $request, ApiAccessDirectory $directory, string $kind): JsonResponse
    {
        $scope = $this->readScope($request, $kind);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $query = $directory->query($scope, $kind, (string) ($data['search'] ?? ''));
        $capabilities = ['canCreate' => $directory->canCreate($scope, $kind)];

        // Roles and permissions are complete selection catalogs. Only users/members are paginated.
        if ($kind !== 'users') {
            $rows = $query->get();
            $grants = $directory->grants($scope, $kind, $rows);

            return response()->json(['data' => $rows->map(fn ($row) => $directory->present($scope, $row, grants: $grants))->values()->all(), 'capabilities' => $capabilities]);
        }

        $page = $query->paginate(ApiPagination::perPage())->withQueryString();
        $grants = $directory->grants($scope, $kind, $page->getCollection());
        $page->through(fn ($row) => $directory->present($scope, $row, grants: $grants));

        return response()->json([...ApiPagination::format($page), 'capabilities' => $capabilities]);
    }

    private function show(Request $request, ApiAccessDirectory $directory, string $kind, int $id): JsonResponse
    {
        $scope = $this->readScope($request, $kind);

        return response()->json(['data' => $directory->present($scope, $directory->query($scope, $kind)->findOrFail($id), true)]);
    }

    private function readScope(Request $request, string $kind): AccessScope
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $id = $request->route('organization');
        $organization = $id === null ? null : $user->organizations()->whereKey($id)->firstOrFail();
        $scope = new AccessScope($user, $organization);
        $scope->authorize($organization ? PermissionNames::ROLES_VIEW : Permissions::name($kind, 'view', PermissionScope::Global));

        return $scope;
    }

    private function writeScope(Request $request): AccessScope
    {
        return AccessScope::resolve($request, $request->routeIs('api.v1.organization-access.*'), requireSubmittedOrganization: false);
    }
}
