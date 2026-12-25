<?php

use App\Authorization\AccessDirectory;
use App\Authorization\AccessScope;
use App\Authorization\ApiAccessDirectory;
use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Directories\DirectoryFilterCounts;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

it('keeps access directory query counts constant as users and roles grow', function (bool $organizationScope): void {
    $actor = User::factory()->create(['name' => 'Actor']);
    $organization = $organizationScope ? Organization::factory()->create() : null;
    if ($organization) {
        $actor->organizations()->attach($organization);
    }
    $scope = fn () => new AccessScope($actor, $organization);
    $permissionModel = $organization ? OrganizationPermission::class : Permission::class;
    $ids = [];
    foreach (['roles.view', 'roles.edit', 'roles.delete', 'users.view', 'users.edit', 'sample.view'] as $name) {
        $permission = $permissionModel::create(['name' => $name, 'guard_name' => 'web']);
        $ids[] = $permission->id;
        if ($organization) {
            DB::table('organization_permission_user')->insert(['organization_id' => $organization->id, 'user_id' => $actor->id, 'permission_id' => $permission->id]);
        } else {
            $actor->globalPermissions()->attach($permission);
        }
    }
    $outside = $permissionModel::create(['name' => 'sample.edit', 'guard_name' => 'web']);
    $create = function (int $i) use ($organization, $ids, $outside): User {
        $user = User::factory()->create(['name' => 'Member '.$i]);
        $role = $organization ? $organization->roles()->create(['name' => 'Reader '.$i, 'guard_name' => 'web']) : Role::create(['name' => 'Reader '.$i, 'guard_name' => 'web']);
        $role->permissions()->attach($i === 2 ? $outside->id : $ids[5]);
        if ($organization) {
            $user->organizations()->attach($organization);
            DB::table('organization_role_user')->insert(['organization_id' => $organization->id, 'user_id' => $user->id, 'organization_role_id' => $role->id]);
            DB::table('organization_permission_user')->insert(['organization_id' => $organization->id, 'user_id' => $user->id, 'permission_id' => $ids[5]]);
        } else {
            $user->roles()->attach($role);
            $user->globalPermissions()->attach($ids[5]);
        }

        return $user;
    };
    $create(1);
    $measure = function (string $kind, bool $api) use ($scope): array {
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $access = $scope();
            if ($api) {
                $directory = app(ApiAccessDirectory::class);
                $rows = $directory->query($access, $kind)->get();
                $grants = $directory->grants($access, $kind, $rows);
                $result = $rows->map(fn ($row) => $directory->present($access, $row, grants: $grants))->all();
            } else {
                $result = app(AccessDirectory::class)->read($access, $kind, '')['rows']->items();
            }

            return [count(DB::getQueryLog()), $result];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };
    $baseline = [];
    foreach (['users', 'roles'] as $kind) {
        foreach ([false, true] as $api) {
            $baseline[$kind][(int) $api] = $measure($kind, $api)[0];
        }
    }
    foreach (range(2, 8) as $i) {
        $create($i);
    }
    foreach (['users', 'roles'] as $kind) {
        foreach ([false, true] as $api) {
            [$queries, $rows] = $measure($kind, $api);
            expect($queries)->toBe($baseline[$kind][(int) $api]);
            $first = collect($rows)->firstWhere('name', $kind === 'users' ? 'Member 1' : 'Reader 1');
            $second = collect($rows)->firstWhere('name', $kind === 'users' ? 'Member 2' : 'Reader 2');
            expect($api ? $first['capabilities']['canEdit'] : $first['editable'])->toBeTrue()
                ->and($api ? $second['capabilities']['canEdit'] : $second['editable'])->toBeFalse();
            if ($kind === 'roles') {
                expect($api ? $first['capabilities']['canDelete'] : $first['deletable'])->toBeFalse();
                if (! $api) {
                    expect($first['usersCount'])->toBe(1);
                }
            }
        }
    }
})->with([false, true]);

it('aggregates filter counts in one query and omits unauthorized relations', function (): void {
    $organization = Organization::factory()->create();
    $other = Organization::factory()->create();
    $first = Location::query()->forceCreate(['organization_id' => $organization->id, 'name' => 'First', 'code' => 'A', 'type' => 'internal', 'icon' => 'map-pin', 'is_active' => true]);
    Location::query()->forceCreate(['organization_id' => $organization->id, 'name' => 'Second', 'code' => 'B', 'type' => 'external', 'icon' => 'map-pin', 'is_active' => false]);
    Location::query()->forceCreate(['organization_id' => $other->id, 'name' => 'Other', 'code' => 'A', 'type' => 'internal', 'icon' => 'map-pin', 'is_active' => true]);
    Floor::query()->forceCreate(['organization_id' => $organization->id, 'location_id' => $first->id, 'floor_number' => 1]);
    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $counts = app(DirectoryFilterCounts::class)->read(Location::query()->forOrganization($organization)->select(['id', 'is_active']), [
            'active' => ['sql' => 'is_active', 'bindings' => []],
        ], ['floors' => true, 'rooms' => false]);
        expect($counts)->toBe(['total' => 2, 'active' => 1, 'has_floors' => 1, 'has_rooms' => null]);
        $queries = DB::getQueryLog();
        expect($queries)->toHaveCount(1)->and($queries[0]['query'])->not->toContain('"rooms"');
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});
