<?php

use App\Models\Floor\Floor;
use App\Models\Location\Location;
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
        ->where('workspace.canViewLocations', true)
        ->where('workspace.groups', fn ($groups) => array_diff(['dashboard', 'access'], workspaceMenuKeys($groups)) === []
            && ! in_array('locations', workspaceMenuKeys($groups), true)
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
    $this->actingAs($user)->from(url('/dashboard'))->post(route('locale.update'), ['locale' => 'uk'])->assertRedirect('/dashboard');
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

it('switches only between active locations of the current organization and can return to all locations', function (): void {
    $user = User::factory()->create();
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $outside = Organization::factory()->create();
    $user->organizations()->attach([$first->id, $second->id]);
    $permission = OrganizationPermission::firstOrCreate(['name' => 'locations.view', 'guard_name' => 'web']);
    foreach ([$first, $second] as $organization) {
        DB::table('organization_permission_user')->insert(['organization_id' => $organization->id, 'user_id' => $user->id, 'permission_id' => $permission->id]);
    }

    $create = fn (Organization $organization, string $code, bool $active = true) => Location::query()->forceCreate([
        'organization_id' => $organization->id, 'name' => $code, 'code' => $code,
        'type' => 'internal', 'icon' => 'map-pin', 'is_active' => $active,
    ]);
    $location = $create($first, 'A');
    $inactive = $create($first, 'B', false);
    $foreign = $create($second, 'C');
    $private = $create($outside, 'D');
    $select = route('location.select');

    $this->actingAs($user)->withSession(['workspace.organization_id' => $first->id])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.canViewLocations', true)
        ->where('workspace.activeLocationId', null)
        ->has('workspace.locations', 1)
        ->where('workspace.locations.0.id', $location->id)
        ->where('workspace.locations.0.name', 'A'));

    $this->from(url('/dashboard'))->post($select, ['organization_id' => $first->id, 'location_id' => $location->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('workspace.location_id', $location->id);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.activeLocationId', $location->id));
    foreach ([$inactive, $foreign, $private] as $invalid) {
        $this->postJson($select, ['organization_id' => $first->id, 'location_id' => $invalid->id])
            ->assertNotFound()->assertSessionHas('workspace.location_id', $location->id);
    }
    $this->postJson($select, ['organization_id' => $second->id, 'location_id' => $foreign->id])->assertNotFound();
    $this->postJson($select, ['organization_id' => $first->id])->assertUnprocessable()->assertJsonValidationErrors('location_id');
    $this->post($select, ['organization_id' => $first->id, 'location_id' => null])
        ->assertRedirect(route('dashboard'))->assertSessionMissing('workspace.location_id');
    $this->post($select, ['organization_id' => $first->id, 'location_id' => $location->id])->assertRedirect();
    $this->post(route('organization.select'), ['organization_id' => $second->id])->assertSessionMissing('workspace.location_id');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.activeLocationId', null)
        ->has('workspace.locations', 1)->where('workspace.locations.0.id', $foreign->id));
    $this->post($select, ['organization_id' => $second->id, 'location_id' => $foreign->id])->assertRedirect();

    $foreign->update(['is_active' => false]);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.activeLocationId', null)->has('workspace.locations', 0))
        ->assertSessionMissing('workspace.location_id');
    $foreign->update(['is_active' => true]);
    $this->post($select, ['organization_id' => $second->id, 'location_id' => $foreign->id])->assertRedirect();
    DB::table('organization_permission_user')->where('organization_id', $second->id)->where('user_id', $user->id)->delete();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.canViewLocations', false)
        ->where('workspace.activeLocationId', null)->has('workspace.locations', 0))->assertSessionMissing('workspace.location_id');
    $this->postJson($select, ['organization_id' => $second->id, 'location_id' => $foreign->id])->assertForbidden();
});

it('requires authentication and verified email for choosing a location', function (): void {
    $this->post(route('location.select'), ['organization_id' => 1, 'location_id' => null])->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())
        ->postJson(route('location.select'), ['organization_id' => 1, 'location_id' => null])->assertForbidden();
});

it('reloads the sidebar source page in the newly selected workspace', function (): void {
    $user = User::factory()->create();
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $user->organizations()->attach([$first->id, $second->id]);
    foreach (['locations.view', 'floors.view', 'rooms.view'] as $name) {
        $permission = OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        foreach ([$first, $second] as $organization) {
            DB::table('organization_permission_user')->insert(['organization_id' => $organization->id, 'user_id' => $user->id, 'permission_id' => $permission->id]);
        }
    }
    $location = Location::forceCreate(['organization_id' => $first->id, 'name' => 'A', 'code' => 'A', 'type' => 'internal', 'icon' => 'map-pin', 'is_active' => true]);
    $otherLocation = Location::forceCreate(['organization_id' => $second->id, 'name' => 'B', 'code' => 'B', 'type' => 'internal', 'icon' => 'map-pin', 'is_active' => true]);
    $floor = Floor::forceCreate(['organization_id' => $first->id, 'location_id' => $location->id, 'floor_number' => 1]);
    Floor::forceCreate(['organization_id' => $second->id, 'location_id' => $otherLocation->id, 'floor_number' => 2]);
    $this->actingAs($user)->withSession(['workspace.organization_id' => $first->id]);
    $this->from(url('/floors?search=Second&location_id='.$location->id.'&page=2'))
        ->post(route('location.select'), ['organization_id' => $first->id, 'location_id' => $location->id])
        ->assertRedirect('/floors?search=Second');
    $this->get('/floors')->assertInertia(fn (Assert $page) => $page
        ->component('floors/Index')->where('workspace.activeLocationId', $location->id)->where('floors.total', 1));
    $this->from(url('/rooms?location_id='.$location->id.'&floor_id='.$floor->id.'&status=active&page=2'))
        ->post(route('location.select'), ['organization_id' => $first->id, 'location_id' => null])
        ->assertRedirect('/rooms?status=active')->assertSessionMissing('workspace.location_id');
    $this->from(url('/floors/'.$first->id.'?location_id='.$location->id.'&has_rooms=1&page=2'))
        ->post(route('organization.select'), ['organization_id' => $second->id])
        ->assertRedirect(route('floors.organization', $second->id));
    $this->get('/floors/'.$second->id)->assertInertia(fn (Assert $page) => $page
        ->component('floors/Index')->where('workspace.activeOrganizationId', $second->id)
        ->where('floors.total', 1)->where('floors.data.0.locationId', $otherLocation->id));
    $this->from(url('/settings/appearance'))->post(route('organization.select'), ['organization_id' => $first->id])
        ->assertRedirect('/settings/appearance');
    $detail = route('floors.show', [$first->id, $floor->id]).'?section=rooms';
    $this->from($detail)->post(route('location.select'), ['organization_id' => $first->id, 'location_id' => $location->id])
        ->assertRedirect($detail);
    $this->from('https://example.invalid/floors')->post(route('organization.select'), ['organization_id' => $second->id])
        ->assertRedirect('/dashboard');
    DB::table('organization_permission_user')->where('organization_id', $first->id)->where('user_id', $user->id)->delete();
    $this->from(url('/floors'))->post(route('organization.select'), ['organization_id' => $first->id])
        ->assertRedirect('/dashboard');
});

it('groups people and transport separately from warehouse navigation', function (): void {
    $user = User::factory()->create();
    $org = Organization::factory()->create();
    $user->organizations()->attach($org->id);
    foreach (['persons.view', 'vehicles.view', 'containers.view'] as $name) {
        $permission = OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        DB::table('organization_permission_user')->insert(['organization_id' => $org->id, 'user_id' => $user->id, 'permission_id' => $permission->id]);
    }
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.groups', function ($groups) {
            $groups = collect($groups)->keyBy('key');

            return collect($groups['people_and_transport']['items'])->pluck('key')->all() === ['persons', 'vehicles']
                && collect($groups['storage']['items'])->pluck('key')->all() === ['containers'];
        }));
});
