<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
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
