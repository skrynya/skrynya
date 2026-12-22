<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;

it('isolates roles and direct permissions by organization membership', function (): void {
    $user = User::factory()->create();
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $outsider = User::factory()->create();
    $user->organizations()->attach([$first->id, $second->id]);

    $ids = app(Shortflake::class);
    $role = $ids->next();
    $globalRole = $ids->next();
    $globalRead = $ids->next();
    $read = $ids->next();
    $write = $ids->next();
    DB::table('organization_roles')->insert(['id' => $role, 'organization_id' => $first->id, 'name' => 'Editor']);
    DB::table('organization_permissions')->insert([
        ['id' => $read, 'name' => 'items.read', 'guard_name' => 'web'],
        ['id' => $write, 'name' => 'items.write', 'guard_name' => 'web'],
    ]);
    DB::table('permissions')->insert(['id' => $globalRead, 'name' => 'items.read', 'guard_name' => 'web']);
    DB::table('roles')->insert(['id' => $globalRole, 'name' => 'Global editor', 'guard_name' => 'web']);
    DB::table('role_has_permissions')->insert(['role_id' => $globalRole, 'permission_id' => $globalRead]);
    DB::table('model_has_roles')->insert(['role_id' => $globalRole, 'model_id' => $outsider->id, 'model_type' => User::class]);
    DB::table('organization_role_permission')->insert(['organization_role_id' => $role, 'permission_id' => $read]);
    DB::table('organization_role_user')->insert(['organization_id' => $first->id, 'user_id' => $user->id, 'organization_role_id' => $role]);
    DB::table('organization_permission_user')->insert(['organization_id' => $second->id, 'user_id' => $user->id, 'permission_id' => $write]);

    expect($user->hasOrganizationPermission($first, 'items.read'))->toBeTrue()
        ->and($user->hasOrganizationPermission($first, 'items.write'))->toBeFalse()
        ->and($user->hasOrganizationPermission($second, 'items.read'))->toBeFalse()
        ->and($user->hasOrganizationPermission($second, 'items.write'))->toBeTrue()
        ->and($user->hasOrganizationPermission($first, 'items.read', 'api'))->toBeFalse()
        ->and($outsider->hasOrganizationPermission($first, 'items.read'))->toBeFalse();

    expect(fn () => DB::transaction(fn () => DB::table('organization_role_user')->insert([
        'organization_id' => $second->id, 'user_id' => $user->id, 'organization_role_id' => $role,
    ])))->toThrow(QueryException::class, 'foreign key constraint');
    expect(fn () => DB::transaction(fn () => DB::table('organization_permission_user')->insert([
        'organization_id' => $first->id, 'user_id' => $outsider->id, 'permission_id' => $read,
    ])))->toThrow(QueryException::class, 'foreign key constraint');

    $user->organizations()->detach($first);
    expect($user->hasOrganizationPermission($first, 'items.read'))->toBeFalse()
        ->and($user->hasOrganizationPermission($second, 'items.write'))->toBeTrue();

    $user->organizations()->detach($second);
    expect($user->hasOrganizationPermission($second, 'items.write'))->toBeFalse();
});

it('rejects cross-organization inventory references and preserves the organization when an optional reference is deleted', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $ids = app(Shortflake::class);
    $brand = $ids->next();
    $item = $ids->next();
    $category = $ids->next();
    DB::table('brands')->insert(['id' => $brand, 'organization_id' => $first->id, 'name' => 'Test']);
    DB::table('categories')->insert(['id' => $category, 'organization_id' => $second->id, 'name' => 'Test', 'icon' => 'box']);
    DB::table('items')->insert(['id' => $item, 'organization_id' => $first->id, 'name' => 'Test', 'brand_id' => $brand]);

    expect(fn () => DB::transaction(fn () => DB::table('items')->insert([
        'id' => $ids->next(), 'organization_id' => $second->id, 'name' => 'Invalid', 'brand_id' => $brand,
    ])))->toThrow(QueryException::class, 'foreign key constraint');
    expect(fn () => DB::transaction(fn () => DB::table('item_category_pivot')->insert([
        'id' => $ids->next(), 'organization_id' => $first->id, 'item_id' => $item, 'category_id' => $category,
    ])))->toThrow(QueryException::class, 'foreign key constraint');

    DB::table('brands')->where('id', $brand)->delete();
    $this->assertDatabaseHas('items', ['id' => $item, 'organization_id' => $first->id, 'brand_id' => null]);
});

it('does not create legacy inventory sharing tables', function (): void {
    expect(Schema::hasTable('inventory_access_grants'))->toBeFalse()
        ->and(Schema::hasTable('inventory_access_grant_events'))->toBeFalse();
});

it('keeps hierarchical and serial placement references inside the organization', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $ids = app(Shortflake::class);
    $location = $ids->next();
    $container = $ids->next();
    $item = $ids->next();
    $otherItem = $ids->next();
    $serial = $ids->next();

    DB::table('locations')->insert(['id' => $location, 'organization_id' => $first->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'home']);
    DB::table('containers')->insert(['id' => $container, 'organization_id' => $first->id, 'code' => 'box', 'friendly_name' => 'Box']);
    DB::table('items')->insert([
        ['id' => $item, 'organization_id' => $first->id, 'name' => 'Item'],
        ['id' => $otherItem, 'organization_id' => $first->id, 'name' => 'Other item'],
    ]);
    DB::table('serial_numbers')->insert(['id' => $serial, 'organization_id' => $first->id, 'item_id' => $otherItem, 'serial_number' => 'serial']);

    expect(fn () => DB::transaction(fn () => DB::table('floors')->insert([
        'id' => $ids->next(), 'organization_id' => $second->id, 'location_id' => $location, 'floor_number' => 1,
    ])))->toThrow(QueryException::class, 'foreign key constraint');

    expect(fn () => DB::transaction(fn () => DB::table('item_container')->insert([
        'id' => $ids->next(), 'organization_id' => $first->id, 'item_id' => $item,
        'container_id' => $container, 'serial_number_id' => $serial, 'quantity' => 1,
    ])))->toThrow(QueryException::class, 'foreign key constraint');

    $placement = $ids->next();
    DB::table('item_container')->insert([
        'id' => $placement, 'organization_id' => $first->id, 'item_id' => $otherItem,
        'container_id' => $container, 'serial_number_id' => $serial, 'quantity' => 1,
    ]);
    DB::table('serial_numbers')->where('id', $serial)->delete();
    $this->assertDatabaseHas('item_container', ['id' => $placement, 'organization_id' => $first->id, 'serial_number_id' => null]);
});

it('keeps vehicle stock revisions scoped to the owning organization without a separate id', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $item = app(Shortflake::class)->next();
    DB::table('items')->insert(['id' => $item, 'organization_id' => $first->id, 'name' => 'Stock']);

    expect(fn () => DB::transaction(fn () => DB::table('vehicle_stock_revisions')->insert([
        'item_id' => $item, 'organization_id' => $second->id, 'revision' => str_repeat('a', 32),
    ])))->toThrow(QueryException::class, 'foreign key constraint');

    DB::table('vehicle_stock_revisions')->insert([
        'item_id' => $item, 'organization_id' => $first->id, 'revision' => str_repeat('a', 32),
    ]);
    $this->assertDatabaseHas('vehicle_stock_revisions', ['item_id' => $item, 'organization_id' => $first->id]);

    $first->delete();
    $this->assertDatabaseMissing('vehicle_stock_revisions', ['item_id' => $item]);
});
