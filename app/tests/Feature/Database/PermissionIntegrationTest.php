<?php

use App\Authorization\AccessScope;
use App\Authorization\GlobalPermissions;
use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\OrganizationPermissions;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionPresentation;
use App\Authorization\PermissionSet;
use App\Authorization\RoleNames;
use App\Http\Controllers\Access\AccessController;
use App\Http\Controllers\Api\V1\RoomController as ApiRoomController;
use App\Http\Controllers\Room\RoomController;
use App\Http\Controllers\SystemSettings\ReferenceController;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Room\Room;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Permissions\Attributes\Permission as PermissionAttribute;
use Skrynya\Laravel\Permissions\Discovery\PermissionDiscovery;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Permissions\Jobs\SyncPermissionsJob;
use Skrynya\Laravel\Permissions\Services\PermissionSynchronizer;

it('synchronizes separate permission catalogs with Shortflake IDs without granting access', function (): void {
    $manual = Permission::create(['name' => 'manual.special', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $role = Role::create(['name' => 'reader']);
    $role->permissions()->attach($manual->id);
    $user->roles()->attach($role->id);
    $user->organizations()->attach($organization->id);
    $connection = DB::connection()->getName();
    Bus::dispatchNow(new SyncPermissionsJob($connection));
    expect(Permission::where('name', 'users.view')->exists())->toBeTrue()
        ->and(Permission::where('name', 'items.view')->exists())->toBeFalse()
        ->and(DB::table('organization_permissions')->where('name', 'items.view')->exists())->toBeTrue()
        ->and(DB::table('organization_permissions')->where('name', 'users.view')->exists())->toBeFalse()
        ->and($user->hasGlobalPermission('manual.special'))->toBeTrue()
        ->and($user->hasGlobalPermission('users.view'))->toBeFalse()
        ->and($user->hasOrganizationPermission($organization, 'items.view'))->toBeFalse()
        ->and($role->permissions()->pluck('permissions.id')->all())->toBe([$manual->id]);
    $permission = Permission::where('name', 'users.view')->sole();
    expect($permission->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and(app(PermissionSynchronizer::class)->sync($connection))->toBe(0)
        ->and(Permission::where('name', 'users.view')->sole()->id)->toBe($permission->id);
    expect(collect(app(Schedule::class)->events())->first(fn ($event) => $event->description === 'background-tasks:permissions.sync')->expression)->toBe('*/15 * * * *');
    expect(collect(app(Schedule::class)->events())->contains(fn ($event) => $event->description === 'permissions:sync'))->toBeFalse();
});

it('does not leak permissions between guards or globally and verifies direct grants', function (): void {
    $user = User::factory()->create();
    $api = Role::create(['name' => 'api role', 'guard_name' => 'api']);
    $web = Permission::create(['name' => 'special.view', 'guard_name' => 'web']);
    $apiPermission = Permission::create(['name' => 'special.view', 'guard_name' => 'api']);
    $api->permissions()->attach([$web->id, $apiPermission->id]);
    $user->roles()->attach($api->id);
    expect($user->hasGlobalPermission('special.view'))->toBeFalse()
        ->and($user->hasGlobalPermission('special.view', 'api'))->toBeTrue();
    $user->globalPermissions()->attach($web->id);
    expect($user->hasGlobalPermission('special.view'))->toBeTrue();
});

it('rolls permission synchronization back with the surrounding installation transaction', function (): void {
    expect(fn () => DB::transaction(function (): void {
        Bus::dispatchNow(new SyncPermissionsJob(DB::connection()->getName()));
        expect(Permission::count())->toBeGreaterThan(0);
        throw new RuntimeException('Synthetic rollback');
    }))->toThrow(RuntimeException::class, 'Synthetic rollback');
    expect(Permission::count())->toBe(0)->and(DB::table('organization_permissions')->count())->toBe(0);
});

it('discovers implemented permissions from canonical controllers using the original scopes', function (): void {
    $attributes = fn (string $controller, string $method) => array_map(
        fn (ReflectionAttribute $attribute) => $attribute->newInstance()->key(),
        (new ReflectionMethod($controller, $method))->getAttributes(PermissionAttribute::class),
    );
    expect($attributes(RoomController::class, 'update'))->toBe([
        (new PermissionAttribute('rooms.edit', PermissionScope::Organization))->key(),
    ])->and($attributes(ApiRoomController::class, 'update'))->toBe([])
        ->and($attributes(AccessController::class, 'updateRole'))->toContain(
            (new PermissionAttribute('roles.edit', PermissionScope::Global))->key(),
            (new PermissionAttribute('roles.edit', PermissionScope::Organization))->key(),
        )->and($attributes(ReferenceController::class, 'update'))->toContain(
            (new PermissionAttribute('countries.edit', PermissionScope::Global))->key(),
        );

    $discovered = collect(app(PermissionDiscovery::class)->discover())->map(fn (PermissionAttribute $permission) => $permission->key());
    foreach ([
        new PermissionAttribute('rooms.edit', PermissionScope::Organization),
        new PermissionAttribute('roles.edit', PermissionScope::Global),
        new PermissionAttribute('roles.edit', PermissionScope::Organization),
        new PermissionAttribute('countries.edit', PermissionScope::Global),
        new PermissionAttribute('items.view', PermissionScope::Organization),
        new PermissionAttribute('backups.restore', PermissionScope::Global),
    ] as $permission) {
        expect($discovered->filter(fn ($key) => $key === $permission->key()))->toHaveCount(1);
    }

    // Unported permissions remain in the temporary registries until their actual controller exists.
    $pendingOrganization = array_map(fn (ReflectionAttribute $attribute) => $attribute->newInstance()->name, (new ReflectionClass(OrganizationPermissions::class))->getAttributes(PermissionAttribute::class));
    $pendingGlobal = array_map(fn (ReflectionAttribute $attribute) => $attribute->newInstance()->name, (new ReflectionClass(GlobalPermissions::class))->getAttributes(PermissionAttribute::class));
    expect($pendingOrganization)->toContain('equipments.layout-edit')->not->toContain('rooms.edit', 'items.view')
        ->and($pendingGlobal)->toContain('backups.restore', 'countries.create')->not->toContain('countries.edit');
});

it('reads permission group icons from controllers and pending registries without mixing scopes', function (): void {
    $presentation = app(PermissionPresentation::class);
    expect($presentation->for('rooms.edit', PermissionScope::Organization))->toMatchArray(['groupIcon' => Room::DEFAULT_ICON, 'icon' => 'pencil', 'tone' => 'amber'])
        ->and($presentation->for('rooms.edit', PermissionScope::Global)['groupIcon'])->toBe('folder')
        ->and($presentation->for('roles.edit', PermissionScope::Organization)['groupIcon'])->toBe('shield-check')
        ->and($presentation->for('roles.edit', PermissionScope::Global)['groupIcon'])->toBe('shield-check')
        ->and($presentation->for('countries.create', PermissionScope::Global)['groupIcon'])->toBe('flag')
        ->and($presentation->for('items.view', PermissionScope::Organization)['groupIcon'])->toBe('package')
        ->and($presentation->for('backups.restore', PermissionScope::Global)['groupIcon'])->toBe('database');
});

it('uses a single application permission name catalog without changing discovered scopes', function (): void {
    $declared = collect(app(PermissionDiscovery::class)->discover())->pluck('name')->unique()->sort()->values()->all();
    $constants = array_values((new ReflectionClass(PermissionNames::class))->getConstants());
    sort($constants, SORT_STRING);

    expect($constants)->toBe($declared)
        ->and(Permissions::name('locations', 'view'))->toBe('locations.view')
        ->and(Permissions::name('equipments', 'layout-edit'))->toBe('equipments.layout-edit')
        ->and(PermissionNames::ROLES_VIEW)->toBe('roles.view');
    expect(fn () => Permissions::name('vehicles', 'delete'))->toThrow(InvalidArgumentException::class);
    expect(fn () => Permissions::name('LOCATIONS', 'view'))->toThrow(InvalidArgumentException::class);
});

it('caches package permission definitions but not effective organization grants', function (): void {
    config(['permissions.catalog_cache.store' => 'array']);
    Permissions::clear();
    expect(config('permissions.catalog_cache.enabled'))->toBeTrue();
    expect(Permissions::name('locations', 'view', PermissionScope::Organization))->toBe(PermissionNames::LOCATIONS_VIEW);
    $cached = Cache::store('array')->get(config('permissions.catalog_cache.key'));
    expect($cached)->toBeArray()->toHaveCount(count(Permissions::definitions()))
        ->and(collect($cached)->firstWhere('name', 'locations.view'))->toMatchArray(['scope' => 'organization', 'guard' => 'web']);
    expect(fn () => Permissions::name('locations', 'view', PermissionScope::Global))->toThrow(InvalidArgumentException::class);

    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $user->organizations()->attach($organization->id);
    $permission = OrganizationPermission::firstOrCreate(['name' => PermissionNames::LOCATIONS_VIEW, 'guard_name' => 'web']);
    expect($user->hasOrganizationPermission($organization, Permissions::name('locations', 'view', PermissionScope::Organization)))->toBeFalse();
    $grant = ['organization_id' => $organization->id, 'user_id' => $user->id, 'permission_id' => $permission->id];
    DB::table('organization_permission_user')->insert($grant);
    expect($user->hasOrganizationPermission($organization, Permissions::name('locations', 'view', PermissionScope::Organization)))->toBeTrue();
    DB::table('organization_permission_user')->where($grant)->delete();
    expect($user->hasOrganizationPermission($organization, Permissions::name('locations', 'view', PermissionScope::Organization)))->toBeFalse();
    expect(Cache::store('array')->get(config('permissions.catalog_cache.key')))->toBe($cached);
});

it('reuses organization permission prerequisites without widening access', function (): void {
    expect(OrganizationAccessRequirements::for('locations'))->toBe(['locations.view'])
        ->and(OrganizationAccessRequirements::for('floors', 'edit'))->toBe(['locations.view', 'floors.view', 'floors.edit'])
        ->and(OrganizationAccessRequirements::for('rooms', 'edit'))->toBe(['locations.view', 'floors.view', 'rooms.view', 'rooms.edit'])
        ->and(OrganizationAccessRequirements::for('items', 'create'))->toBe(['items.view', 'items.create'])
        ->and(OrganizationAccessRequirements::allows(new PermissionSet(['rooms.view', 'rooms.edit']), 'rooms', 'edit'))->toBeFalse()
        ->and(OrganizationAccessRequirements::allows(new PermissionSet(['locations.view', 'floors.view', 'rooms.view']), 'rooms', 'edit'))->toBeFalse()
        ->and(OrganizationAccessRequirements::allows(new PermissionSet(['locations.view', 'floors.view', 'rooms.view', 'rooms.edit']), 'rooms', 'edit'))->toBeTrue();
});

it('keeps built-in role names scope-specific and protected case-insensitively', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $global = new AccessScope($user);
    $local = new AccessScope($user, $organization);

    expect(RoleNames::protectedFor(false))->toBe('administrator')
        ->and(RoleNames::protectedFor(true))->toBe('Owner')
        ->and($global->isProtectedRoleName('ADMINISTRATOR'))->toBeTrue()
        ->and($global->isProtectedRoleName('Owner'))->toBeFalse()
        ->and($local->isProtectedRoleName('owner'))->toBeTrue()
        ->and($local->isProtectedRoleName('administrator'))->toBeFalse()
        ->and($local->isProtectedRoleName('Custom role'))->toBeFalse();
});
