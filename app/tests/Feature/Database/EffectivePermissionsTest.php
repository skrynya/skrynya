<?php

use App\Authorization\EffectivePermissions;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Floors\FloorDirectory;
use App\Services\Locations\LocationDirectory;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

it('loads organization capabilities with one query and preserves membership, guards and scope', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $user->organizations()->attach([$first->id, $second->id]);
    $edit = OrganizationPermission::create(['name' => 'locations.edit', 'guard_name' => 'web']);
    $create = OrganizationPermission::create(['name' => 'locations.create', 'guard_name' => 'web']);
    $floorView = OrganizationPermission::create(['name' => 'floors.view', 'guard_name' => 'web']);
    $floorCreate = OrganizationPermission::create(['name' => 'floors.create', 'guard_name' => 'web']);
    $rooms = OrganizationPermission::create(['name' => 'rooms.view', 'guard_name' => 'web']);
    $wrongGuard = OrganizationPermission::create(['name' => 'locations.delete', 'guard_name' => 'api']);
    $role = $first->roles()->create(['name' => 'operator', 'guard_name' => 'web']);
    $role->permissions()->attach([$create->id, $floorView->id, $floorCreate->id, $edit->id, $wrongGuard->id]);
    $apiRole = $first->roles()->create(['name' => 'api role', 'guard_name' => 'api']);
    $apiRole->permissions()->attach($rooms->id);
    DB::table('organization_role_user')->insert([
        ['organization_id' => $first->id, 'user_id' => $user->id, 'organization_role_id' => $role->id],
        ['organization_id' => $first->id, 'user_id' => $user->id, 'organization_role_id' => $apiRole->id],
    ]);
    DB::table('organization_permission_user')->insert([
        ['organization_id' => $first->id, 'user_id' => $user->id, 'permission_id' => $edit->id],
        ['organization_id' => $second->id, 'user_id' => $user->id, 'permission_id' => $rooms->id],
    ]);
    $locations = app(LocationDirectory::class);
    $floors = app(FloorDirectory::class);
    $effective = app(EffectivePermissions::class);

    DB::enableQueryLog();
    try {
        DB::flushQueryLog();
        $capabilities = $locations->capabilities($user, $first);
        expect(DB::getQueryLog())->toHaveCount(1);
        expect($capabilities)->toBe([
            'canCreate' => true, 'canEdit' => true, 'canDelete' => false,
            'canViewFloors' => true, 'canViewRooms' => false, 'canViewEquipments' => false,
            'canViewContainers' => false, 'canCreateFloor' => true,
        ]);
        DB::flushQueryLog();
        expect($floors->capabilities($user, $first)['canCreate'])->toBeTrue();
        expect(DB::getQueryLog())->toHaveCount(1);
        DB::flushQueryLog();
        $names = $effective->organizations($user, [$first->id, $second->id]);
        expect(DB::getQueryLog())->toHaveCount(1);
        expect($names[$first->id])->toHaveCount(4)->toContain('locations.edit', 'floors.view')
            ->and($names[$second->id])->toBe(['rooms.view']);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($other->organizationPermissionSet($first)->allows('locations.create'))->toBeFalse()
        ->and($user->organizationPermissionSet($second)->allows('locations.create'))->toBeFalse();
    $user->organizations()->detach($first->id);
    expect($user->organizationPermissionSet($first)->allows('locations.create'))->toBeFalse();
    expect($user->organizationPermissionSet($second)->allows('rooms.view'))->toBeTrue();
});

it('loads global grants with one query, de-duplicates them and observes revocations', function (): void {
    $user = User::factory()->create();
    $web = Permission::create(['name' => 'sample.view', 'guard_name' => 'web']);
    $edit = Permission::create(['name' => 'sample.edit', 'guard_name' => 'web']);
    $api = Permission::create(['name' => 'sample.delete', 'guard_name' => 'api']);
    $role = Role::create(['name' => 'reader', 'guard_name' => 'web']);
    $role->permissions()->attach([$web->id, $edit->id, $api->id]);
    $user->roles()->attach($role->id);
    $user->globalPermissions()->attach($web->id);
    DB::enableQueryLog();
    try {
        DB::flushQueryLog();
        $set = $user->globalPermissionSet();
        expect($set->allows('sample.view', 'sample.edit'))->toBeTrue()
            ->and($set->allows('sample.delete'))->toBeFalse();
        expect(DB::getQueryLog())->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
    expect(app(EffectivePermissions::class)->global($user))->toHaveCount(2);
    $user->roles()->detach($role->id);
    expect($user->globalPermissionSet()->allows('sample.edit'))->toBeFalse()
        ->and($user->globalPermissionSet()->allows('sample.view'))->toBeTrue();
});
