<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;
use Skrynya\Laravel\Shortflake\Shortflake;

function accessGrant(User $user, array $names): array
{
    $ids = [];
    foreach ($names as $name) {
        $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $user->globalPermissions()->attach($permission);
        $ids[$name] = $permission->id;
    }

    return $ids;
}

it('authorizes each global administration page separately', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/access')->assertForbidden();
    $this->get('/access/users')->assertForbidden();
    $this->get('/access/roles')->assertForbidden();
    $this->get('/access/permissions')->assertForbidden();
    accessGrant($user, ['users.view']);
    $this->get('/access')->assertRedirect('/access/users');
    $this->get('/access/users')->assertInertia(fn (Assert $page) => $page
        ->component('access/Index')->where('kind', 'users')
        ->where('organization', null)->where('visibleKinds', ['users'])->where('counts.users', 1)->missing('counts.roles')->missing('counts.permissions')->has('rows.data', 1)->missing('rows.data.0.password'));
    $this->get('/access/roles')->assertForbidden();
    $this->get('/access/permissions')->assertForbidden();
});

it('creates accounts without automatic email verification or privileges', function (): void {
    $admin = User::factory()->create();
    $this->actingAs($admin)->post('/access/users', ['name' => 'New account', 'email' => 'new@example.test', 'password' => 'Valid-Password123!', 'password_confirmation' => 'Valid-Password123!'])->assertForbidden();
    accessGrant($admin, ['users.create', 'users.view']);
    $this->post('/access/users', ['name' => 'New account', 'email' => 'new@example.test', 'password' => 'Valid-Password123!', 'password_confirmation' => 'Valid-Password123!', 'email_verified_at' => now()])->assertRedirect('/access/users');
    $user = User::whereEmail('new@example.test')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse()->and($user->roles()->count())->toBe(0)->and($user->globalPermissions()->count())->toBe(0);
});

it('creates and edits roles and assigns direct permissions within the actor authority', function (): void {
    $admin = User::factory()->create();
    $target = User::factory()->create(['name' => 'Target']);
    $ids = accessGrant($admin, ['roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'users.view', 'users.edit', 'countries.view', 'permissions.view']);
    $this->actingAs($admin)->post('/access/roles', ['name' => 'Reader', 'icon' => 'book-open', 'permission_ids' => [$ids['countries.view']]])->assertRedirect('/access/roles');
    $role = Role::whereName('Reader')->firstOrFail();
    $this->get('/access/roles')->assertInertia(fn (Assert $page) => $page->component('access/Index')->where('rows.data.0.name', 'Reader')->where('rows.data.0.icon', 'book-open')->where('rows.data.0.editable', true)->where('deleteDialog.titleKey', 'access.delete_role')->where('deleteDialog.descriptionKey', 'access.delete_confirm'));
    $origin = route('roles.index', ['search' => 'Reader']);
    $this->withHeader('Referer', $origin)->patch('/access/roles/'.$role->id, ['name' => 'Catalog reader', 'permission_ids' => [$ids['countries.view']]])->assertRedirect($origin);
    $this->withoutHeader('Referer');
    $this->patch('/access/users/'.$target->id.'/grants', ['role_ids' => [$role->id], 'permission_ids' => [$ids['users.view']]])->assertRedirect('/access/users');
    expect($target->hasGlobalPermission('countries.view'))->toBeTrue()->and($target->hasGlobalPermission('users.view'))->toBeTrue();
    $this->get('/access/permissions?search=countries')->assertInertia(fn (Assert $page) => $page->where('kind', 'permissions')->has('rows.data', 1)->where('rows.data.0.roles.0', 'Catalog reader'));
    $this->deleteJson('/access/roles/'.$role->id)->assertUnprocessable();
    $this->patch('/access/users/'.$target->id.'/grants', ['role_ids' => [], 'permission_ids' => []])->assertRedirect('/access/users');
    $this->delete('/access/roles/'.$role->id)->assertRedirect('/access/roles');
    expect($role->fresh())->toBeNull();
});

it('prevents grants beyond the actor rights and editing their own or protected administrator access', function (): void {
    $actor = User::factory()->create();
    $target = User::factory()->create();
    $ids = accessGrant($actor, ['roles.view', 'roles.create', 'roles.edit', 'users.edit']);
    $privileged = Permission::create(['name' => 'backups.restore', 'guard_name' => 'web']);
    $adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'web']);
    $adminRole->permissions()->attach($privileged);
    $this->actingAs($actor)->postJson('/access/roles', ['name' => 'Escalation', 'permission_ids' => [$privileged->id]])->assertForbidden();
    $this->patchJson('/access/users/'.$target->id.'/grants', ['role_ids' => [], 'permission_ids' => [$privileged->id]])->assertForbidden();
    $this->patchJson('/access/users/'.$target->id.'/grants', ['role_ids' => [$adminRole->id], 'permission_ids' => []])->assertForbidden();
    $this->patchJson('/access/users/'.$actor->id.'/grants', ['role_ids' => [], 'permission_ids' => []])->assertForbidden();
    $this->patchJson('/access/roles/'.$adminRole->id, ['name' => 'Changed', 'permission_ids' => []])->assertForbidden();
    $role = Role::create(['name' => 'Own role', 'guard_name' => 'web']);
    $role->permissions()->attach($ids['roles.view']);
    $actor->roles()->attach($role);
    $this->patchJson('/access/roles/'.$role->id, ['name' => 'Changed', 'permission_ids' => []])->assertForbidden();
    expect($target->roles()->count())->toBe(0)->and($target->globalPermissions()->count())->toBe(0);
});

it('keeps organization role and member grants isolated and rejects stale scope', function (): void {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $target = User::factory()->create(['name' => 'New member']);
    $permissions = [];
    foreach (['roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'items.view'] as $name) {
        $permissions[$name] = OrganizationPermission::create(['name' => $name, 'guard_name' => 'web'])->id;
    }
    $writer = app(OrganizationWriter::class);
    $first = $writer->create($owner, ['name' => 'First']);
    $second = $writer->create($outsider, ['name' => 'Private']);
    $otherRole = new OrganizationRole(['name' => 'Foreign role', 'guard_name' => 'web']);
    $otherRole->forceFill(['organization_id' => $second->id])->save();
    $url = '/organizations/'.$first->id;
    $otherUrl = '/organizations/'.$second->id;
    $rolesTab = $url.'?tab=roles';
    $membersTab = $url.'?tab=members';
    $this->actingAs($owner)->get($rolesTab)->assertInertia(fn (Assert $page) => $page
        ->component('organizations/Show')->where('organization.id', $first->id)
        ->where('tab', 'roles')->where('accessCounts.users', 1)->where('accessCounts.roles', 1)->where('accessCounts.permissions', 5)->has('access.rows.data', 1)->where('access.rows.data.0.name', 'Owner'));
    $this->get('/access/roles')->assertForbidden();
    $this->get('/access')->assertForbidden();
    $this->get($otherUrl.'?tab=roles')->assertForbidden();
    $this->postJson($url.'/roles', ['organization_id' => $second->id, 'name' => 'Wrong scope', 'permission_ids' => []])->assertConflict();
    $this->postJson($otherUrl.'/roles', ['organization_id' => $second->id, 'name' => 'Wrong membership', 'permission_ids' => []])->assertForbidden();
    // Explicit organization links remain correct even if another workspace is active.
    $third = $writer->create($owner, ['name' => 'Third']);
    $this->post(route('organization.select'), ['organization_id' => $third->id])->assertRedirect();
    $this->post($url.'/roles', ['organization_id' => $first->id, 'name' => 'Reader', 'permission_ids' => [$permissions['items.view']]])->assertRedirect($rolesTab)->assertSessionHas('workspace.organization_id', $third->id);
    expect($third->roles()->where('name', 'Reader')->exists())->toBeFalse();
    $role = $first->roles()->where('name', 'Reader')->firstOrFail();
    $this->postJson($url.'/members', ['organization_id' => $first->id, 'email' => $target->email, 'role_ids' => [$otherRole->id], 'permission_ids' => []])->assertUnprocessable();
    expect($target->organizations()->count())->toBe(0);
    $this->post($url.'/members', ['organization_id' => $first->id, 'email' => $target->email, 'role_ids' => [$role->id], 'permission_ids' => []])->assertRedirect($membersTab);
    expect($target->hasOrganizationPermission($first, 'items.view'))->toBeTrue()->and($target->hasOrganizationPermission($second, 'items.view'))->toBeFalse();
    $this->get($membersTab)->assertInertia(fn (Assert $page) => $page->where('access.kind', 'users')->has('access.rows.data', 2));
    $this->get($url.'?tab=permissions')->assertInertia(fn (Assert $page) => $page->where('access.kind', 'permissions')->has('access.rows.data', 5)
        ->where('access.rows.data.0.name', 'items.view')
        ->where('access.rows.data.0.presentation.groupIcon', 'package')
        ->where('access.rows.data.0.presentation.icon', 'eye')
        ->where('access.rows.data.0.presentation.tone', 'sky'));
    $this->patchJson($url.'/members/'.$outsider->id.'/grants', ['organization_id' => $first->id, 'role_ids' => [], 'permission_ids' => []])->assertNotFound();
    $this->patchJson($url.'/roles/'.$otherRole->id, ['organization_id' => $first->id, 'name' => 'Wrong', 'permission_ids' => []])->assertNotFound();
    $this->patch($url.'/members/'.$target->id.'/grants', ['organization_id' => $first->id, 'role_ids' => [], 'permission_ids' => []])->assertRedirect($membersTab);
    expect($target->hasOrganizationPermission($first, 'items.view'))->toBeFalse();
    $this->get('/organization-roles')->assertNotFound();
    $this->get('/organization-members')->assertNotFound();
    $this->get('/organization-permissions')->assertNotFound();
    $this->actingAs($target)->get($rolesTab)->assertForbidden();
});

it('offers a single global access link to users with any view permission', function (): void {
    $actor = User::factory()->create();
    accessGrant($actor, ['permissions.view']);
    $this->actingAs($actor)->get('/access')->assertRedirect('/access/permissions');
    $this->get('/access/permissions')->assertInertia(fn (Assert $page) => $page
        ->where('visibleKinds', ['permissions'])->where('counts.permissions', 1)->missing('counts.users')->missing('counts.roles')
        ->where('workspace.groups.1.items.0.key', 'access')
        ->where('workspace.groups.1.items.0.href', '/access')
        ->has('workspace.groups.1.items', 1));
});

it('allows the organization Owner to configure their reserved role without losing administrative access', function (): void {
    $owner = User::factory()->create();
    $manager = User::factory()->create();
    $target = User::factory()->create();
    $ids = [];
    foreach (['roles.view', 'roles.edit', 'roles.create', 'roles.delete', 'items.view'] as $name) {
        $ids[$name] = OrganizationPermission::create(['name' => $name, 'guard_name' => 'web'])->id;
    }
    $org = app(OrganizationWriter::class)->create($owner, ['name' => 'Workspace']);
    $role = $org->roles()->whereName('Owner')->sole();
    $new = OrganizationPermission::create(['name' => 'items.create', 'guard_name' => 'web']);
    $otherGuard = OrganizationPermission::create(['name' => 'machine.read', 'guard_name' => 'api']);
    $role->permissions()->attach($otherGuard);
    $org->users()->attach([$manager->id, $target->id]);
    $managerRole = new OrganizationRole(['name' => 'Manager', 'guard_name' => 'web']);
    $managerRole->forceFill(['organization_id' => $org->id])->save();
    $managerRole->permissions()->attach(array_values($ids));
    DB::table('organization_role_user')->insert([
        'organization_id' => $org->id, 'organization_role_id' => $managerRole->id, 'user_id' => $manager->id,
    ]);
    $url = '/organizations/'.$org->id;
    $endpoint = $url.'/roles/'.$role->id;
    $full = [...array_values($ids), $new->id];
    $this->actingAs($owner)->get($url.'?tab=roles&search=Owner')->assertInertia(fn (Assert $page) => $page
        ->where('access.rows.data.0.owner', true)->where('access.rows.data.0.editable', true)->where('access.rows.data.0.deletable', false)
        ->where('access.rows.data.0.requiredPermissionIds', fn ($required) => collect($required)->sort()->values()->all() === collect([$ids['roles.view'], $ids['roles.edit']])->sort()->values()->all()));
    expect($owner->hasOrganizationPermission($org, 'items.create'))->toBeFalse();
    $this->patchJson($endpoint, ['organization_id' => $org->id, 'name' => 'Renamed', 'permission_ids' => $full])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->patchJson($endpoint, ['organization_id' => $org->id, 'name' => 'Owner', 'permission_ids' => [$new->id]])->assertUnprocessable()->assertJsonValidationErrors('permission_ids');
    $this->patchJson($endpoint, ['organization_id' => $org->id, 'name' => 'Owner', 'permission_ids' => [...$full, $otherGuard->id]])->assertUnprocessable();
    $this->patch($endpoint, ['organization_id' => $org->id, 'name' => 'Owner', 'icon' => 'crown', 'permission_ids' => $full])->assertRedirect($url.'?tab=roles');
    expect($owner->hasOrganizationPermission($org, 'items.create'))->toBeTrue()
        ->and($owner->hasOrganizationPermission($org, 'roles.edit'))->toBeTrue()
        ->and($role->fresh()->getExtraKey('icon'))->toBe('crown')
        ->and($role->permissions()->whereKey($otherGuard->id)->exists())->toBeTrue();
    $this->deleteJson($endpoint, ['organization_id' => $org->id])->assertForbidden();
    $this->patchJson($url.'/members/'.$target->id.'/grants', ['organization_id' => $org->id, 'role_ids' => [$role->id], 'permission_ids' => []])->assertForbidden();
    $this->actingAs($manager)->get($url.'?tab=roles&search=Owner')->assertInertia(fn (Assert $page) => $page->where('access.rows.data.0.editable', false));
    $this->patchJson($endpoint, ['organization_id' => $org->id, 'name' => 'Owner', 'permission_ids' => $full])->assertForbidden();

    app('auth')->forgetGuards();
    $this->withToken($owner->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)
        ->patchJson('http://api.skrynya.test/api/v1'.$endpoint, ['organization_id' => $org->id, 'name' => 'Owner', 'permission_ids' => array_values($ids)])->assertNoContent();
    expect($owner->hasOrganizationPermission($org, 'items.create'))->toBeFalse()
        ->and($owner->hasOrganizationPermission($org, 'roles.view'))->toBeTrue();
});

it('allows the holder of the global administrator role to maintain it without unlocking protected operations', function (): void {
    $admin = User::factory()->create();
    $manager = User::factory()->create();
    $target = User::factory()->create();
    $ids = [];
    foreach (['roles.view', 'roles.edit', 'roles.create', 'roles.delete', 'users.edit', 'users.view'] as $name) {
        $ids[$name] = Permission::create(['name' => $name, 'guard_name' => 'web'])->id;
    }
    $administrator = Role::create(['name' => 'administrator', 'guard_name' => 'web']);
    $administrator->permissions()->attach(array_values($ids));
    $admin->roles()->attach($administrator);
    $manager->globalPermissions()->attach(array_values($ids));
    $new = Permission::create(['name' => 'backups.view', 'guard_name' => 'web']);
    $otherGuard = Permission::create(['name' => 'machine.read', 'guard_name' => 'api']);
    $organizationPermission = OrganizationPermission::create(['name' => 'items.view', 'guard_name' => 'web']);
    $administrator->permissions()->attach($otherGuard);

    $url = '/access/roles/'.$administrator->id;
    $full = [...array_values($ids), $new->id];
    $this->actingAs($admin)->get('/access/roles?search=administrator')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.protected', true)->where('rows.data.0.owner', false)
        ->where('rows.data.0.editable', true)->where('rows.data.0.deletable', false)
        ->where('rows.data.0.requiredPermissionIds', fn ($required) => collect($required)->sort()->values()->all() === collect([$ids['roles.view'], $ids['roles.edit']])->sort()->values()->all()));
    expect($admin->hasGlobalPermission('backups.view'))->toBeFalse();

    $this->patchJson($url, ['name' => 'Renamed', 'permission_ids' => $full])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->patchJson($url, ['name' => 'administrator', 'permission_ids' => [$new->id]])->assertUnprocessable()->assertJsonValidationErrors('permission_ids');
    $this->patchJson($url, ['name' => 'administrator', 'permission_ids' => [...$full, $organizationPermission->id]])->assertUnprocessable();
    $this->patchJson($url, ['name' => 'administrator', 'permission_ids' => [...$full, $otherGuard->id]])->assertUnprocessable();
    $this->patch($url, ['name' => 'administrator', 'icon' => 'shield-check', 'permission_ids' => $full])->assertRedirect('/access/roles');
    expect($admin->hasGlobalPermission('backups.view'))->toBeTrue()
        ->and($administrator->permissions()->whereKey($otherGuard->id)->exists())->toBeTrue();
    $this->deleteJson($url)->assertForbidden();
    $this->patchJson('/access/users/'.$target->id.'/grants', ['role_ids' => [$administrator->id], 'permission_ids' => []])->assertForbidden();
    $this->actingAs($manager)->get('/access/roles?search=administrator')->assertInertia(fn (Assert $page) => $page->where('rows.data.0.editable', false));
    $this->patchJson($url, ['name' => 'administrator', 'permission_ids' => array_values($ids)])->assertForbidden();

    app('auth')->forgetGuards();
    $this->withToken($admin->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)
        ->patchJson('http://api.skrynya.test/api/v1/roles/'.$administrator->id, ['name' => 'administrator', 'permission_ids' => array_values($ids)])->assertNoContent();
    expect($admin->hasGlobalPermission('backups.view'))->toBeFalse()
        ->and($admin->hasGlobalPermission('roles.edit'))->toBeTrue();
});

it('uses attribute-defined permission presentation for global permissions and preserves unknown permission fallbacks', function (): void {
    $admin = User::factory()->create();
    accessGrant($admin, ['permissions.view', 'roles.view', 'backups.restore', 'custom.extension']);

    $this->actingAs($admin)->get('/access/permissions?search=backups.restore')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.name', 'backups.restore')
        ->where('rows.data.0.presentation.groupIcon', 'database')
        ->where('rows.data.0.presentation.icon', 'refresh-cw')
        ->where('rows.data.0.presentation.tone', 'violet'));
    $this->get('/access/permissions?search=custom.extension')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.presentation.groupIcon', 'folder')
        ->where('rows.data.0.presentation.icon', 'key-round')
        ->where('rows.data.0.presentation.tone', 'neutral'));
    $this->get('/access/roles')->assertInertia(fn (Assert $page) => $page
        ->where('permissions', fn ($options) => collect($options)->firstWhere('name', 'backups.restore')['presentation']['icon'] === 'refresh-cw'));
});

it('validates role and permission IDs within the shortflake range before assigning grants', function (): void {
    $actor = User::factory()->create();
    $target = User::factory()->create();
    accessGrant($actor, ['roles.create', 'users.edit']);
    $invalid = Shortflake::MAX + 1;
    $this->actingAs($actor)->postJson('/access/roles', ['name' => 'Invalid role', 'permission_ids' => [$invalid]])
        ->assertUnprocessable()->assertJsonValidationErrors('permission_ids.0');
    $this->patchJson('/access/users/'.$target->id.'/grants', ['role_ids' => [$invalid], 'permission_ids' => [true]])
        ->assertUnprocessable()->assertJsonValidationErrors(['role_ids.0', 'permission_ids.0']);
    expect($target->roles()->count())->toBe(0)->and($target->globalPermissions()->count())->toBe(0);
});
