<?php

use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Laravel\Fortify\Fortify;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

function mobileApi(string $path): string
{
    return 'http://api.skrynya.test/api/v1/'.$path;
}

it('restricts the JSON API to the configured host, refuses unauthenticated and browser-only requests', function (): void {
    $this->get('http://api.skrynya.test/login')->assertNotFound()->assertJsonStructure(['message']);
    $this->get('http://localhost/api/v1/me')->assertNotFound();
    $this->get(mobileApi('me'))->assertUnauthorized()->assertJsonStructure(['message']);
    $this->actingAs(User::factory()->create(), 'web')->get(mobileApi('me'))->assertUnauthorized();
    $this->get('http://localhost/dashboard')->assertOk();
});

it('issues expiring hashed tokens, identifies the current device and revokes it', function (): void {
    $user = User::factory()->create(['password' => 'Test-password123!']);
    $data = ['email' => $user->email, 'password' => 'Test-password123!', 'device_name' => 'iPhone'];
    $response = $this->postJson(mobileApi('auth/token'), $data)->assertCreated()->assertJsonStructure(['token', 'token_type', 'expires_at']);
    $token = $response->json('token');
    $stored = $user->tokens()->firstOrFail();
    expect($stored->token)->not->toBe($token)->and($stored->expires_at)->not->toBeNull()->and($stored->getKey())->toBeInt();
    $this->withToken($token)->getJson(mobileApi('me'))->assertOk()->assertJsonPath('data.email', $user->email)->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.extra');
    app('auth')->forgetGuards();
    $this->getJson(mobileApi('me/tokens'))->assertOk()->assertJsonPath('data.0.current', true)->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('data.0.token');
    app('auth')->forgetGuards();
    $this->deleteJson(mobileApi('me/tokens/current'))->assertNoContent();
    app('auth')->forgetGuards();
    $this->getJson(mobileApi('me'))->assertUnauthorized();
});

it('rejects wrong passwords, unverified accounts, and missing or incorrect two-factor proof', function (): void {
    $user = User::factory()->create(['password' => 'Test-password123!']);
    $data = ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'phone'];
    $this->postJson(mobileApi('auth/token'), $data)->assertUnauthorized();
    expect($user->tokens()->count())->toBe(0);
    $unverified = User::factory()->unverified()->create(['password' => 'Test-password123!']);
    $this->postJson(mobileApi('auth/token'), [...$data, 'email' => $unverified->email, 'password' => 'Test-password123!'])->assertForbidden();
    $user->forceFill(['two_factor_secret' => Fortify::currentEncrypter()->encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery-code']))])->save();
    $this->postJson(mobileApi('auth/token'), [...$data, 'password' => 'Test-password123!'])->assertConflict()->assertJsonPath('code', 'two_factor_required');
    $this->postJson(mobileApi('auth/token'), [...$data, 'password' => 'Test-password123!', 'recovery_code' => 'bad'])->assertUnauthorized();
    $this->postJson(mobileApi('auth/token'), [...$data, 'password' => 'Test-password123!', 'recovery_code' => 'test-recovery-code'])->assertCreated();
    expect($user->fresh()->recoveryCodes())->not->toContain('test-recovery-code');
});

it('rejects expired tokens and tokens without mobile scope and isolates organization access', function (): void {
    $user = User::factory()->create();
    $expired = $user->createToken('expired', ['mobile'], now()->subMinute())->plainTextToken;
    $this->withToken($expired)->getJson(mobileApi('me'))->assertUnauthorized();
    app('auth')->forgetGuards();
    $wrong = $user->createToken('other', ['other'], now()->addHour())->plainTextToken;
    $this->withToken($wrong)->getJson(mobileApi('me'))->assertForbidden();
    app('auth')->forgetGuards();
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $org = Organization::factory()->create();
    $this->withToken($token)->getJson(mobileApi('organizations/'.$org->id))->assertForbidden();
    $this->getJson(mobileApi('organizations/'.$org->id.'/members'))->assertNotFound();
    $this->getJson(mobileApi('organizations/memberships'))->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('pagination.total', 0);
    $this->getJson(mobileApi('workspace?organization_id='.$org->id))->assertNotFound();
    $this->getJson(mobileApi('workspace'))->assertOk()->assertJsonPath('data.active_organization_id', null);
});

it('exposes compact reference records and enforces the same create and edit permissions', function (): void {
    $user = User::factory()->create();
    $icon = Icon::create(['name' => 'tag']);
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $this->withToken($token)->getJson(mobileApi('icons'))->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.view', 'guard_name' => 'web']));
    $this->getJson(mobileApi('icons'))->assertOk()->assertJsonMissingPath('editSchema')->assertJsonMissingPath('data.0.edit')->assertJsonPath('capabilities.canEdit', false)->assertJsonMissingPath('canEdit')->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('rows');
    $this->patchJson(mobileApi('icons/'.$icon->id), ['name' => 'house'])->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.create', 'guard_name' => 'web']));
    $this->getJson(mobileApi('icons'))->assertOk()->assertJsonMissingPath('createSchema')->assertJsonPath('capabilities.canCreate', true);
    $this->postJson(mobileApi('icons'), ['name' => 'house'])->assertCreated()->assertJsonPath('data.name', 'house');
    $this->assertDatabaseHas('icons', ['name' => 'house']);
});

it('documents every API operation in modular OpenAPI and resolves local references', function (): void {
    $directory = dirname(base_path()).'/openapi';
    $spec = json_decode(file_get_contents($directory.'/openapi.json'), true, flags: JSON_THROW_ON_ERROR);
    $operations = [];
    $operationIds = [];
    foreach ($spec['paths'] as $path => $definition) {
        [$file, $key] = explode('#/', $definition['$ref'], 2);
        $module = json_decode(file_get_contents($directory.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($module[$key] as $method => $operation) {
            $operations[] = strtoupper($method).' api/v1'.$path;
            $operationIds[] = $operation['operationId'];
        }
    }
    $routes = [];
    foreach (app('router')->getRoutes() as $route) {
        if (str_starts_with((string) $route->getName(), 'api.v1.')) {
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = $method.' '.$route->uri();
            }
        }
    }
    expect(array_values(array_unique($operationIds)))->toBe($operationIds);
    sort($operations);
    sort($routes);
    expect($operations)->toBe($routes);
    $files = glob($directory.'/*/*.json');
    foreach ($files as $file) {
        $document = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        array_walk_recursive($document, function ($value, $key) use ($file): void {
            if ($key !== '$ref') {
                return;
            }
            [$relative, $pointer] = explode('#/', $value, 2);
            $target = json_decode(file_get_contents(dirname($file).'/'.$relative), true, flags: JSON_THROW_ON_ERROR);
            expect($target)->toHaveKey($pointer);
        });
    }
});

it('rejects escalation and mismatched organization writes through the mobile API', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $target = User::factory()->create();
    $permission = OrganizationPermission::create(['name' => 'roles.view', 'guard_name' => 'web']);
    foreach (['roles.create', 'roles.edit'] as $name) {
        OrganizationPermission::create(['name' => $name, 'guard_name' => 'web']);
    }
    $writer = app(OrganizationWriter::class);
    $first = $writer->create($owner, ['name' => 'First']);
    $second = $writer->create($other, ['name' => 'Second']);
    $foreignRole = $second->roles()->firstOrFail();
    $this->withToken($owner->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson(mobileApi('workspace?organization_id='.$first->id))->assertOk()->assertJsonPath('data.active_organization_id', $first->id);
    $this->postJson(mobileApi('organizations/'.$first->id.'/roles'), ['organization_id' => $second->id, 'name' => 'Reader', 'permission_ids' => [$permission->id]])->assertConflict();
    $this->postJson(mobileApi('organizations/'.$second->id.'/roles'), ['organization_id' => $second->id, 'name' => 'Reader', 'permission_ids' => []])->assertForbidden();
    $this->postJson(mobileApi('organizations/'.$first->id.'/roles'), ['organization_id' => $first->id, 'name' => 'Reader', 'permission_ids' => [$permission->id]])->assertCreated()->assertJsonStructure(['data' => ['id']]);
    $this->postJson(mobileApi('organizations/'.$first->id.'/members'), ['organization_id' => $first->id, 'email' => $target->email, 'role_ids' => [$foreignRole->id], 'permission_ids' => []])->assertUnprocessable();
    expect($target->organizations()->count())->toBe(0);
});

it('revokes all device tokens after changing password', function (): void {
    $user = User::factory()->create(['password' => 'Test-password123!']);
    $other = User::factory()->create();
    $otherToken = $other->createToken('other', ['mobile'], now()->addHour())->accessToken;
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $user->createToken('second', ['mobile'], now()->addHour());
    $this->withToken($token)->deleteJson(mobileApi('me/tokens/'.$otherToken->id))->assertNotFound();
    $this->putJson(mobileApi('me/password'), ['current_password' => 'incorrect', 'password' => 'New-password123!', 'password_confirmation' => 'New-password123!'])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    $this->putJson(mobileApi('me/password'), ['current_password' => 'Test-password123!', 'password' => 'New-password123!', 'password_confirmation' => 'New-password123!'])->assertNoContent();
    expect($user->tokens()->count())->toBe(0)->and($other->tokens()->count())->toBe(1);
    app('auth')->forgetGuards();
    $this->getJson(mobileApi('me'))->assertUnauthorized();
});

it('validates mobile token requests before issuing or consuming any token', function (): void {
    $user = User::factory()->create(['password' => 'Test-password123!']);
    $this->postJson(mobileApi('auth/token'), ['email' => $user->email])->assertUnprocessable()->assertJsonValidationErrors(['password', 'device_name']);
    $this->postJson(mobileApi('auth/token'), ['email' => $user->email, 'password' => 'Test-password123!', 'device_name' => 'phone', 'code' => '123456', 'recovery_code' => 'recovery'])
        ->assertUnprocessable()->assertJsonValidationErrors(['code', 'recovery_code']);
    expect($user->tokens()->count())->toBe(0);
});

it('exposes configured locales separately from the profile and supports choosing a locale before sign-in', function (): void {
    $this->getJson(mobileApi('locales'))->assertOk()->assertJsonPath('data.0.code', 'uk')->assertJsonPath('data.1.code', 'en')
        ->assertJsonStructure(['data' => [['code', 'label', 'flag']]])->assertJsonMissingPath('pagination');
    $this->getJson(mobileApi('locales?page=2'))->assertOk()->assertJsonCount(2, 'data');
    $user = User::factory()->create();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson(mobileApi('me'))->assertOk()->assertJsonMissingPath('available_locales');
    $this->putJson(mobileApi('me/locale'), ['locale' => 'uk'])->assertOk()->assertJsonPath('data.locale', 'uk')->assertJsonMissingPath('available_locales');
});

it('groups organization capabilities and pagination without eager location records', function (): void {
    $user = User::factory()->create();
    foreach (['organizations.view', 'organizations.create', 'organizations.edit'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    foreach (['roles.view', 'roles.create', 'locations.view'] as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Group organization']);
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson(mobileApi('organizations'))->assertOk()
        ->assertJsonPath('capabilities.canCreate', true)->assertJsonMissingPath('canCreate')
        ->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('organizations')
        ->assertJsonPath('pagination.current_page', 1)->assertJsonMissingPath('data.0.qr_logo')->assertJsonMissingPath('data.0.rolesCount');
    $this->getJson(mobileApi('organizations/'.$org->id))->assertOk()->assertJsonMissingPath('locations')
        ->assertJsonPath('capabilities.canViewLocations', true)->assertJsonPath('capabilities.canManageAccess', true)
        ->assertJsonPath('capabilities.canEdit', true)->assertJsonMissingPath('canViewLocations')->assertJsonMissingPath('canEdit');
    $this->getJson(mobileApi('organizations/'.$org->id.'/roles'))->assertOk()
        ->assertJsonPath('capabilities.canCreate', true)->assertJsonMissingPath('canCreate')
        ->assertJsonCount(1, 'data')->assertJsonMissingPath('pagination')->assertJsonMissingPath('rows')->assertJsonMissingPath('permissions')->assertJsonMissingPath('data.0.permission_ids');
    $this->getJson(mobileApi('organizations/'.$org->id.'/roles/'.$org->roles()->firstOrFail()->id))->assertOk()->assertJsonStructure(['data' => ['permission_ids', 'capabilities']]);
});

it('exposes independent global reference APIs and accent settings without a sections directory', function (): void {
    $user = User::factory()->create();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    foreach (['countries' => 'countries', 'currencies' => 'currencies', 'icons' => 'icons', 'units-of-measurement' => 'units_of_measurement', 'unit-of-measurement-types' => 'unit_of_measurement_types'] as $resource => $permission) {
        $this->getJson(mobileApi($resource))->assertForbidden();
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $permission.'.view', 'guard_name' => 'web']));
        $response = $this->getJson(mobileApi($resource))->assertOk()->assertJsonStructure(['data', 'capabilities'])->assertJsonMissingPath('rows');
        if ($resource === 'icons') {
            $response->assertJsonStructure(['pagination']);
        } else {
            $response->assertJsonMissingPath('pagination');
        }
    }
    $this->getJson(mobileApi('system-settings'))->assertNotFound();
    $this->getJson(mobileApi('system-settings/icons'))->assertNotFound();
    $this->getJson(mobileApi('system-settings/accent'))->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'settings.view', 'guard_name' => 'web']));
    $this->getJson(mobileApi('system-settings/accent'))->assertOk()->assertJsonStructure(['data' => ['accent_color']])->assertJsonMissingPath('sections');
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.edit', 'guard_name' => 'web']));
    $icon = Icon::create(['name' => 'tag']);
    $this->patchJson(mobileApi('icons/'.$icon->id), ['name' => 'house'])->assertOk()->assertJsonPath('data.name', 'house');
    $this->assertDatabaseHas('icons', ['id' => $icon->id, 'name' => 'house']);
    $this->deleteJson(mobileApi('icons/'.$icon->id))->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.delete', 'guard_name' => 'web']));
    $this->deleteJson(mobileApi('icons/'.$icon->id))->assertNoContent();
    $this->assertDatabaseMissing('icons', ['id' => $icon->id]);
});

it('returns the same root pagination on subsequent resource pages and preserves filters', function (): void {
    $user = User::factory()->create();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.view', 'guard_name' => 'web']));
    foreach (range(1, 25) as $number) {
        Icon::create(['name' => sprintf('page-icon-%02d', $number)]);
    }
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $url = mobileApi('icons?search=page-icon&sort=name-asc');
    $first = $this->getJson($url)->assertOk()->assertJsonCount(24, 'data')->assertJsonPath('pagination.total', 25)->assertJsonPath('pagination.last_page', 2);
    $next = $first->json('pagination.next_page_url');
    expect($next)->toContain('search=page-icon')->toContain('sort=name-asc')->toContain('page=2');
    $this->getJson($next)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'page-icon-25')->assertJsonPath('pagination.current_page', 2)->assertJsonPath('pagination.next_page_url', null);
});

it('keeps workspace and permissions separate and enforces a bounded common page size', function (): void {
    $user = User::factory()->create();
    foreach (['countries.view', 'currencies.view', 'icons.view'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson(mobileApi('workspace'))->assertOk()->assertJsonMissingPath('organizations')->assertJsonMissingPath('permissions');
    $this->getJson(mobileApi('me/permissions?scope=global'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.scope', 'global')->assertJsonCount(3, 'data.0.permissions')->assertJsonMissingPath('pagination');
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Permission scope']);
    $foreign = Organization::factory()->create();
    $this->getJson(mobileApi('me/permissions'))->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.organization_id', $org->id);
    $this->getJson(mobileApi('me/permissions?scope=organization&organization_id='.$org->id))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.organization_id', $org->id);
    $this->getJson(mobileApi('me/permissions?scope=organization&organization_id='.$foreign->id))->assertNotFound();
    $this->getJson(mobileApi('me/permissions?scope=global&organization_id='.$org->id))->assertUnprocessable();
    $this->getJson(mobileApi('icons?per_page=1'))->assertOk()->assertJsonPath('pagination.per_page', 1)->assertJsonMissingPath('pagination.links');
    $this->getJson(mobileApi('icons?per_page=101'))->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonValidationErrors('per_page');
    $this->getJson(mobileApi('icons?page=0'))->assertUnprocessable()->assertJsonValidationErrors('page');
    config(['app.debug' => true]);
    $this->getJson(mobileApi('does-not-exist'))->assertNotFound()->assertJsonPath('code', 'not_found')->assertJsonMissingPath('trace')->assertJsonMissingPath('exception')->assertHeader('Cache-Control', 'no-store, private');
});

it('returns organization media as authorized separate binary resources and never embeds them in lists', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'organizations.view', 'guard_name' => 'web']));
    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($image);
    $logo = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Logo example', 'logo' => $logo, 'qr_logo' => $logo]);
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $list = $this->withToken($token)->getJson(mobileApi('organizations'))->assertOk()->assertJsonMissingPath('data.0.qr_logo');
    $url = $list->json('data.0.logo');
    expect($url)->toStartWith('/api/v1/organizations/');
    $this->get('http://api.skrynya.test'.$url)->assertOk()->assertHeader('Content-Type', 'image/png');
    app('auth')->forgetGuards();
    $this->withToken($other->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)->get('http://api.skrynya.test'.$url)->assertNotFound();
});

it('returns full role and permission catalogs in both scopes even with pagination parameters while members still paginate', function (): void {
    $user = User::factory()->create();
    foreach (['roles.view', 'permissions.view', 'users.view'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    OrganizationPermission::firstOrCreate(['name' => 'roles.view', 'guard_name' => 'web']);
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Catalog org']);
    $foreign = Organization::factory()->create();
    foreach (range(1, 30) as $number) {
        $name = sprintf('catalog-%02d', $number);
        Role::create(['name' => $name, 'guard_name' => 'web']);
        Permission::create(['name' => $name.'.view', 'guard_name' => 'web']);
        OrganizationRole::forceCreate(['name' => $name, 'guard_name' => 'web', 'organization_id' => $org->id]);
        OrganizationPermission::create(['name' => $name.'.view', 'guard_name' => 'web']);
    }
    OrganizationRole::forceCreate(['name' => 'catalog-foreign', 'guard_name' => 'web', 'organization_id' => $foreign->id]);
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    foreach (['roles', 'permissions', 'organizations/'.$org->id.'/roles', 'organizations/'.$org->id.'/permissions'] as $resource) {
        $this->getJson(mobileApi($resource.'?search=catalog-&per_page=10&page=2'))->assertOk()->assertJsonCount(30, 'data')->assertJsonMissingPath('pagination');
        $this->getJson(mobileApi($resource.'?search=catalog-30'))->assertOk()->assertJsonCount(1, 'data');
    }
    $this->getJson(mobileApi('organizations/'.$foreign->id.'/roles'))->assertNotFound();
    $this->getJson(mobileApi('users?per_page=1'))->assertOk()->assertJsonPath('pagination.per_page', 1);
    $this->getJson(mobileApi('organizations/'.$org->id.'/members?per_page=1'))->assertOk()->assertJsonPath('pagination.per_page', 1);
});

it('returns complete country currency and measurement catalogs without suppressing search or sorting', function (): void {
    $user = User::factory()->create();
    foreach (['countries.view', 'currencies.view', 'unit_of_measurement_types.view', 'units_of_measurement.view'] as $permission) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }
    foreach (range(1, 30) as $number) {
        $suffix = chr(65 + intdiv($number - 1, 26)).chr(65 + ($number - 1) % 26);
        $name = sprintf('Catalog %02d', $number);
        Country::create(['name' => $name, 'code' => $suffix]);
        Currency::create(['name' => $name, 'code' => 'Z'.$suffix]);
        $type = UnitOfMeasurementType::create(['name' => $name, 'code' => 'catalog-'.$number, 'icon' => 'ruler', 'color' => '#aaaaff']);
        UnitOfMeasurement::create(['name' => $name, 'short_name' => 'c'.$number, 'unit_type' => $type->code, 'unit_of_measurement_type_id' => $type->id]);
    }
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    foreach (['countries', 'currencies', 'units-of-measurement', 'unit-of-measurement-types'] as $resource) {
        $this->getJson(mobileApi($resource.'?search=Catalog&sort=name-desc&page=2&per_page=10'))->assertOk()->assertJsonCount(30, 'data')->assertJsonPath('data.0.name', 'Catalog 30')->assertJsonMissingPath('pagination');
        $this->getJson(mobileApi($resource.'?search=Catalog%2030'))->assertOk()->assertJsonCount(1, 'data');
    }
});

it('sorts translated reference models without assuming a friendly name base column', function (): void {
    $user = User::factory()->create();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'countries.view', 'guard_name' => 'web']));
    config(['translations.locale' => 'uk', 'translations.fallback_locale' => 'en']);
    $first = Country::create(['name' => 'Zulu', 'code' => 'AA', 'translations' => ['en' => ['friendly_name' => 'Alpha']]]);
    $second = Country::create(['name' => 'Zulu', 'code' => 'AB', 'translations' => ['uk' => ['name' => 'Beta']]]);
    $third = Country::create(['name' => 'Gamma', 'code' => 'AC']);
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson(mobileApi('countries?sort=name-asc'))->assertOk()
        ->assertJsonPath('data.0.id', $first->id)->assertJsonPath('data.0.name', 'Zulu')
        ->assertJsonPath('data.1.id', $second->id)->assertJsonPath('data.2.id', $third->id);
    $this->getJson(mobileApi('countries?sort=name-desc'))->assertOk()->assertJsonPath('data.0.id', $third->id);
});
