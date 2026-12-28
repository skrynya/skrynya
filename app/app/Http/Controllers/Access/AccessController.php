<?php

namespace App\Http\Controllers\Access;

use App\Authorization\AccessDirectory;
use App\Authorization\AccessScope;
use App\Authorization\AccessWriter;
use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Controllers\Controller;
use App\Http\Requests\Access\CreateUserRequest;
use App\Http\Requests\Access\GrantsRequest;
use App\Http\Requests\Access\RoleRequest;
use App\Http\Responses\EditReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

#[PermissionGroup('roles', 'shield-check', scope: PermissionScope::Organization)]
#[PermissionGroup('users', 'users', scope: PermissionScope::Global)]
#[PermissionGroup('roles', 'shield-check', scope: PermissionScope::Global)]
#[PermissionGroup('permissions', 'key-round', scope: PermissionScope::Global)]
final class AccessController extends Controller
{
    public function landing(Request $request): RedirectResponse
    {
        $scope = $this->scope($request);
        foreach (['users', 'roles', 'permissions'] as $kind) {
            if ($scope->can(Permissions::name($kind, 'view', PermissionScope::Global))) {
                return to_route($kind.'.index');
            }
        }
        abort(403);
    }

    #[Permission(PermissionNames::USERS_VIEW, scope: PermissionScope::Global)]
    public function users(Request $request, AccessDirectory $directory): Response
    {
        return $this->index($request, $directory, 'users');
    }

    #[Permission(PermissionNames::ROLES_VIEW, scope: PermissionScope::Global)]
    public function roles(Request $request, AccessDirectory $directory): Response
    {
        return $this->index($request, $directory, 'roles');
    }

    #[Permission(PermissionNames::PERMISSIONS_VIEW, scope: PermissionScope::Global)]
    public function permissions(Request $request, AccessDirectory $directory): Response
    {
        return $this->index($request, $directory, 'permissions');
    }

    #[Permission(PermissionNames::ROLES_CREATE, scope: PermissionScope::Organization)]
    #[Permission(PermissionNames::ROLES_CREATE, scope: PermissionScope::Global)]
    public function storeRole(RoleRequest $request, AccessWriter $writer): RedirectResponse
    {
        $writer->role($this->scope($request), null, $request->validated());

        return $this->saved($request);
    }

    #[Permission(PermissionNames::ROLES_EDIT, scope: PermissionScope::Organization)]
    #[Permission(PermissionNames::ROLES_EDIT, scope: PermissionScope::Global)]
    public function updateRole(RoleRequest $request, AccessWriter $writer): RedirectResponse
    {
        $writer->role($this->scope($request), (int) $request->route('role'), $request->validated());

        return $this->saved($request);
    }

    #[Permission(PermissionNames::ROLES_DELETE, scope: PermissionScope::Organization)]
    #[Permission(PermissionNames::ROLES_DELETE, scope: PermissionScope::Global)]
    public function destroyRole(Request $request, AccessWriter $writer): RedirectResponse
    {
        $writer->deleteRole($this->scope($request), (int) $request->route('role'));

        return $this->saved($request);
    }

    #[Permission(PermissionNames::USERS_CREATE, scope: PermissionScope::Global)]
    public function storeUser(CreateUserRequest $request, AccessWriter $writer): RedirectResponse
    {
        $writer->createUser($this->scope($request), $request->validated());

        return $this->saved($request);
    }

    public function storeMember(GrantsRequest $request, AccessWriter $writer): RedirectResponse
    {
        $writer->addMember($this->scope($request), (string) $request->validated('email'), $request->validated());

        return $this->saved($request);
    }

    #[Permission(PermissionNames::USERS_EDIT, scope: PermissionScope::Global)]
    public function updateGrants(GrantsRequest $request, AccessWriter $writer): RedirectResponse
    {
        $writer->user($this->scope($request), (int) $request->route('user'), $request->validated());

        return $this->saved($request);
    }

    /** @param 'users'|'roles'|'permissions' $kind */
    private function index(Request $request, AccessDirectory $directory, string $kind): Response
    {
        $scope = $this->scope($request);
        $scope->authorize($scope->organization ? PermissionNames::ROLES_VIEW : Permissions::name($kind, 'view', PermissionScope::Global));
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return Inertia::render('access/Index', $directory->read($scope, $kind, (string) ($data['search'] ?? ''), withPresentation: true));
    }

    private function scope(Request $request): AccessScope
    {
        return AccessScope::resolve($request, $request->routeIs('organization-roles.*', 'organization-members.*', 'organization-permissions.*'));
    }

    private function saved(Request $request): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('access.saved')]);

        if ($request->routeIs('organization-roles.*', 'organization-members.*')) {
            return EditReturn::to($request, route('organizations.show', [
                'organization' => $request->route('organization'),
                'tab' => $request->routeIs('organization-roles.*') ? 'roles' : 'members',
            ]));
        }

        return EditReturn::to($request, route(explode('.', (string) $request->route()->getName())[0].'.index'));
    }
}
