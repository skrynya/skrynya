<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\AccessDirectory;
use App\Authorization\AccessScope;
use App\Authorization\AccessWriter;
use App\Http\Requests\Access\CreateUserRequest;
use App\Http\Requests\Access\GrantsRequest;
use App\Http\Requests\Access\RoleRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AccessController
{
    public function users(Request $request, AccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'users');
    }

    public function roles(Request $request, AccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'roles');
    }

    public function permissions(Request $request, AccessDirectory $directory): JsonResponse
    {
        return $this->index($request, $directory, 'permissions');
    }

    public function storeRole(RoleRequest $request, AccessWriter $writer): Response
    {
        $writer->role($this->writeScope($request), null, $request->validated());

        return response()->noContent();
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

    public function storeUser(CreateUserRequest $request, AccessWriter $writer): Response
    {
        $writer->createUser($this->writeScope($request), $request->validated());

        return response()->noContent();
    }

    public function storeMember(GrantsRequest $request, AccessWriter $writer): Response
    {
        $writer->addMember($this->writeScope($request), (string) $request->validated('email'), $request->validated());

        return response()->noContent();
    }

    public function updateGrants(GrantsRequest $request, AccessWriter $writer): Response
    {
        $writer->user($this->writeScope($request), (int) $request->route('user'), $request->validated());

        return response()->noContent();
    }

    /** @param 'users'|'roles'|'permissions' $kind */
    private function index(Request $request, AccessDirectory $directory, string $kind): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $id = $request->route('organization');
        $organization = $id === null ? null : $user->organizations()->whereKey($id)->firstOrFail();
        $scope = new AccessScope($user, $organization);
        $scope->authorize($organization ? 'roles.view' : $kind.'.view');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $result = $directory->read($scope, $kind, (string) ($data['search'] ?? ''));
        unset($result['iconCopy'], $result['deleteDialog']);

        return response()->json($result);
    }

    private function writeScope(Request $request): AccessScope
    {
        return AccessScope::resolve($request, $request->routeIs('api.v1.organization-access.*'));
    }
}
