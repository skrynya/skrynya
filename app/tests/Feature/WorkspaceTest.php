<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

function workspaceMenuKeys(mixed $groups): array
{
    $keys = [];
    $visit = function ($items) use (&$visit, &$keys): void {
        foreach ($items as $item) {
            $keys[] = $item['key'];
            $visit($item['children']);
        }
    };
    foreach ($groups as $group) {
        $visit($group['items']);
    }

    return $keys;
}

it('shows only member organizations and permissions for the active workspace', function (): void {
    // Simulate future routes solely to verify permission-based menu filtering.
    Route::get('/workspace-test-items', fn () => response()->noContent())->name('items.index');
    Route::get('/workspace-test-locations', fn () => response()->noContent())->name('locations.index');
    app('router')->getRoutes()->refreshNameLookups();
    $user = User::factory()->create();
    $first = Organization::factory()->create(['name' => 'First organization']);
    $second = Organization::factory()->create(['name' => 'Second organization']);
    $outside = Organization::factory()->create(['name' => 'Private organization']);
    $user->organizations()->attach([$first->id, $second->id]);
    $first->setExtraKey('icon', 'warehouse')->save();

    $globalPermission = Permission::create(['name' => 'users.view', 'guard_name' => 'web']);
    $globalRole = Role::create(['name' => 'Administrator', 'guard_name' => 'web']);
    $globalRole->permissions()->attach($globalPermission);
    $user->roles()->attach($globalRole);
    $inventory = OrganizationPermission::create(['name' => 'items.view', 'guard_name' => 'web']);
    $storage = OrganizationPermission::create(['name' => 'locations.view', 'guard_name' => 'web']);
    $role = new OrganizationRole(['name' => 'Inventory role', 'guard_name' => 'web']);
    $role->forceFill(['organization_id' => $first->id])->save();
    $role->permissions()->attach($inventory);
    DB::table('organization_role_user')->insert(['organization_id' => $first->id, 'user_id' => $user->id, 'organization_role_id' => $role->id]);
    DB::table('organization_permission_user')->insert(['organization_id' => $second->id, 'user_id' => $user->id, 'permission_id' => $storage->id]);

    $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('workspace.activeOrganizationId', $first->id)
        ->has('workspace.organizations', 2)
        ->where('workspace.canViewOrganizations', false)
        ->where('workspace.organizations.0.icon', 'warehouse')
        ->where('workspace.groups.0.items.0.href', '/dashboard')
        ->where('workspace.groups', fn ($groups) => array_diff(['dashboard', 'access', 'items'], workspaceMenuKeys($groups)) === []
            && ! in_array('locations', workspaceMenuKeys($groups), true)));

    $this->post(route('organization.select'), ['organization_id' => $outside->id])->assertNotFound()->assertSessionHas('workspace.organization_id', $first->id);
    $this->post(route('organization.select'), ['organization_id' => $second->id])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.activeOrganizationId', $second->id)
        ->where('workspace.groups', fn ($groups) => array_diff(['dashboard', 'access', 'locations'], workspaceMenuKeys($groups)) === []
            && ! in_array('items', workspaceMenuKeys($groups), true)));

    $user->organizations()->detach($second);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.activeOrganizationId', $first->id)
        ->has('workspace.organizations', 1));
    $user->organizations()->detach($first);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.activeOrganizationId', null)
        ->has('workspace.organizations', 0))->assertSessionMissing('workspace.organization_id');
});

it('requires authentication for switching organization and setting language', function (): void {
    $this->post(route('organization.select'), ['organization_id' => 1])->assertRedirect('/login');
    $this->post(route('locale.update'), ['locale' => 'uk'])->assertRedirect('/login');
});

it('persists a configured language and rejects unsupported locales', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->from('/dashboard')->post(route('locale.update'), ['locale' => 'uk'])->assertRedirect('/dashboard');
    expect($user->fresh()->getExtraKey('locale'))->toBe('uk');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('localization.locale', 'uk')
        ->where('workspace.copy.dashboard_title', 'Дашборд'));
    $this->postJson(route('locale.update'), ['locale' => 'invalid'])->assertUnprocessable();
    expect($user->fresh()->getExtraKey('locale'))->toBe('uk');
});

it('exposes the organization directory in the switcher for global viewers even without memberships', function (): void {
    $user = User::factory()->create();
    $permission = Permission::create(['name' => 'organizations.view', 'guard_name' => 'web']);
    $user->globalPermissions()->attach($permission);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('workspace.organizations', 0)
        ->where('workspace.canViewOrganizations', true)
        ->where('workspace.canViewActiveOrganization', false)
        ->where('workspace.groups', fn ($groups) => ! in_array('organizations', workspaceMenuKeys($groups), true)));
    $this->get('/organizations')->assertOk();
});
