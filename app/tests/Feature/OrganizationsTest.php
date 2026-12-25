<?php

use App\Enums\Location\LocationType;
use App\Models\Location\Location;
use App\Models\Permission;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

function grantOrganizationManagement(User $user, array $abilities): void
{
    foreach ($abilities as $ability) {
        $permission = Permission::firstOrCreate(['name' => 'organizations.'.$ability, 'guard_name' => 'web']);
        $user->globalPermissions()->attach($permission);
    }
}

it('shows only implemented and authorized organization navigation routes', function (): void {
    $user = User::factory()->create();
    grantOrganizationManagement($user, ['view']);
    $warehouse = Organization::factory()->create(['name' => 'Named warehouse']);
    $user->organizations()->attach($warehouse);
    $permission = Permission::create(['name' => 'users.view', 'guard_name' => 'web']);
    $user->globalPermissions()->attach($permission);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('workspace.groups', 2)
        ->has('workspace.groups.0.items', 1)
        ->has('workspace.groups.1.items', 1)
        ->where('workspace.groups.1.items.0.key', 'access')
        ->where('workspace.canViewOrganizations', true));

    $this->get('/organizations?search=Named')->assertInertia(fn (Assert $page) => $page
        ->component('organizations/Index')
        ->where('canCreate', false)
        ->where('canEdit', false)
        ->has('organizations.data', 1)
        ->where('organizations.data.0.name', 'Named warehouse')
        ->where('organizations.data.0.usersCount', 1));
    $this->get('/organizations?search=not-present')->assertInertia(fn (Assert $page) => $page->has('organizations.data', 0));
});

it('creates a new organization with the creator as owner and updates its branding', function (): void {
    $user = User::factory()->create();
    grantOrganizationManagement($user, ['view', 'create', 'edit']);
    OrganizationPermission::create(['name' => 'items.view', 'guard_name' => 'web']);
    $this->actingAs($user)->post('/organizations', ['name' => 'My warehouse', 'description' => 'Tools', 'icon' => 'warehouse'])->assertRedirect('/organizations');

    $organization = Organization::sole();
    expect($organization->name)->toBe('My warehouse')
        ->and($organization->getExtraKey('icon'))->toBe('warehouse')
        ->and($user->organizations()->whereKey($organization->id)->exists())->toBeTrue()
        ->and($user->hasOrganizationPermission($organization, 'items.view'))->toBeTrue();
    $origin = route('organizations.index', ['search' => 'My', 'page' => 2]);
    $this->withHeader('Referer', $origin)->patch(route('organizations.update', $organization), ['name' => 'Renamed', 'description' => null, 'icon' => 'building-2'])->assertRedirect($origin);
    $this->withoutHeader('Referer');
    $organization->refresh();
    expect($organization->name)->toBe('Renamed')
        ->and($organization->description)->toBeNull()
        ->and($organization->getExtraKey('icon'))->toBe('building-2');
    $this->patchJson(route('organizations.update', $organization), ['name' => 'Invalid', 'logo' => 'data:image/svg+xml;base64,abc'])->assertUnprocessable()->assertJsonValidationErrors('logo');
    expect($organization->fresh()->name)->toBe('Renamed');
});

it('enforces global permissions for viewing creating and editing organizations', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Protected']);
    $user->organizations()->attach($organization);

    $this->actingAs($user)->get('/organizations')->assertForbidden();
    $this->post('/organizations', ['name' => 'Unauthorized'])->assertForbidden();
    $this->patch(route('organizations.update', $organization), ['name' => 'Unauthorized'])->assertForbidden();
    grantOrganizationManagement($user, ['view']);
    $this->get('/organizations')->assertOk();
    $this->post('/organizations', ['name' => 'Unauthorized'])->assertForbidden();
    $this->patch(route('organizations.update', $organization), ['name' => 'Unauthorized'])->assertForbidden();
    expect(Organization::count())->toBe(1)->and($organization->fresh()->name)->toBe('Protected');
});

it('shows organization summary and locations without duplicating access directories or leaking other inventory', function (): void {
    $viewer = User::factory()->create(['name' => 'Organization viewer']);
    $member = User::factory()->create(['name' => 'Second member']);
    $outsider = User::factory()->create(['name' => 'Private member']);
    grantOrganizationManagement($viewer, ['view', 'edit']);
    $locationPermission = OrganizationPermission::create(['name' => 'locations.view', 'guard_name' => 'web']);
    OrganizationPermission::firstOrCreate(['name' => 'roles.view', 'guard_name' => 'web']);
    $writer = app(OrganizationWriter::class);
    $first = $writer->create($viewer, ['name' => 'First workspace']);
    $second = $writer->create($outsider, ['name' => 'Other workspace']);
    $member->organizations()->attach($first);

    $createLocation = function (Organization $organization, string $name, string $code): Location {
        $location = new Location(['name' => $name, 'code' => $code, 'type' => LocationType::INTERNAL, 'icon' => 'warehouse']);
        $location->forceFill(['organization_id' => $organization->id])->save();

        return $location;
    };
    $location = $createLocation($first, 'First location', 'first');
    $imagePath = 'inventory/locations/'.$first->id.'/'.$location->id.'/12345678-1234-1234-1234-123456789abc.webp';
    $location->forceFill(['image' => $imagePath])->save();
    $imageUrl = route('locations.image', ['organization' => $first->id, 'location' => $location->id, 'field' => 'image', 'v' => substr(hash('sha256', $imagePath), 0, 12)], absolute: false);
    $createLocation($second, 'Other location', 'other');

    $this->actingAs($viewer)->get(route('organizations.show', $first))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('organizations/Show')
        ->where('organization.id', $first->id)
        ->where('organization.usersCount', 2)
        ->where('organization.rolesCount', 1)
        ->where('tab', 'overview')
        ->where('access', null)
        ->missing('members')
        ->missing('roles')
        ->where('canViewLocations', true)
        ->has('locations.data', 1)
        ->where('locations.data.0.name', 'First location')
        ->where('locations.data.0.image', $imageUrl));

    $this->get(route('organizations.show', $first).'?tab=roles')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('tab', 'roles')->where('locations', null)->where('canViewLocations', true));

    $this->get(route('organizations.show', $second))->assertInertia(fn (Assert $page) => $page
        ->where('organization.id', $second->id)
        ->where('organization.usersCount', 1)
        ->missing('members')
        ->missing('roles')
        ->where('canViewLocations', false)
        ->where('locations', null));

    // Membership alone does not substitute for the global organization management ability.
    $this->actingAs($member)->get(route('organizations.show', $first))->assertForbidden();
    $this->actingAs($viewer)->patch(route('organizations.update', ['organization' => $first, 'detail' => 1]), ['name' => 'Renamed workspace'])
        ->assertRedirect(route('organizations.show', $first));
    $viewer->organizations()->detach($first);
    $this->get(route('organizations.show', $first))->assertInertia(fn (Assert $page) => $page
        ->where('canViewLocations', false)->where('locations', null));
});

it('validates organization tabs and does not expose access details to global viewers without organization role access', function (): void {
    $viewer = User::factory()->create();
    grantOrganizationManagement($viewer, ['view']);
    $organization = Organization::factory()->create();
    $url = route('organizations.show', $organization);

    $this->actingAs($viewer)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('tab', 'overview')->where('canManageAccess', false)->where('access', null)->where('accessCounts', []));
    foreach (['members', 'roles', 'permissions'] as $tab) {
        $this->getJson($url.'?tab='.$tab)->assertForbidden();
    }
    $this->getJson($url.'?tab=unknown')->assertUnprocessable()->assertJsonValidationErrors('tab');
    $this->getJson($url.'?search='.str_repeat('x', 101))->assertUnprocessable()->assertJsonValidationErrors('search');
});

it('provides localized, allowlisted organization form schemas only for authorized actions', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    grantOrganizationManagement($user, ['view']);
    $this->actingAs($user)->get('/organizations')->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create', null)->where('formSchemas.edit', null));
    $this->get('/organizations/'.$organization->id)->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.edit', null));

    grantOrganizationManagement($user, ['create', 'edit']);
    $this->get('/organizations')->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.mode', 'create')->where('formSchemas.edit.mode', 'edit')
        ->has('formSchemas.create.fields', 6)
        ->where('formSchemas.create.fields', fn ($fields) => collect($fields)->pluck('key')->all() === ['name', 'description', 'icon', 'accent_color', 'logo', 'qr_logo'])
        ->where('formSchemas.edit.fields.0.required', true)
        ->where('formSchemas.edit.fields.0.props.maxlength', 255)
        ->where('formSchemas.edit.fields.1.component', 'textarea')
        ->where('formSchemas.edit.fields.2.component', 'icon-picker')
        ->where('formSchemas.edit.fields.3.component', 'accent-color')
        ->where('formSchemas.edit.fields.3.props.inherit', true)
        ->where('formSchemas.edit.fields.4.component', 'logo-picker')
        ->where('formSchemas.edit.fields.5.component', 'logo-picker'));
    $user->setExtraKey('locale', 'uk')->save();
    $this->get('/organizations/'.$organization->id)->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create', null)
        ->where('formSchemas.edit.fields.0.label', 'Назва')
        ->where('formSchemas.edit.fields.5.description', __('organizations.qr_logo_hint', [], 'uk')));
});
