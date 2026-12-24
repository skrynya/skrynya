<?php

use App\Models\General\Icon;
use App\Models\Permission;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Laravel\Fortify\Fortify;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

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
    $this->withToken($token)->getJson(mobileApi('me'))->assertOk()->assertJsonPath('email', $user->email)->assertJsonMissingPath('password')->assertJsonMissingPath('extra');
    app('auth')->forgetGuards();
    $this->getJson(mobileApi('me/tokens'))->assertOk()->assertJsonPath('data.0.current', true)->assertJsonMissingPath('data.0.token');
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
    $this->getJson(mobileApi('organizations/memberships'))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(mobileApi('workspace?organization_id='.$org->id))->assertNotFound();
    $this->getJson(mobileApi('workspace'))->assertOk()->assertJsonPath('activeOrganizationId', null);
});

it('exposes reference schemas only to editors and enforces the same create and edit permissions', function (): void {
    $user = User::factory()->create();
    $icon = Icon::create(['name' => 'tag']);
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $this->withToken($token)->getJson(mobileApi('system-settings/icons'))->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.view', 'guard_name' => 'web']));
    $this->getJson(mobileApi('system-settings/icons'))->assertOk()->assertJsonPath('editSchema', null)->assertJsonMissingPath('rows.data.0.edit');
    $this->patchJson(mobileApi('system-settings/icons/'.$icon->id), ['values' => ['name' => 'house']])->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'icons.create', 'guard_name' => 'web']));
    $this->getJson(mobileApi('system-settings/icons'))->assertOk()->assertJsonPath('createSchema.mode', 'create');
    $this->postJson(mobileApi('system-settings/icons'), ['values' => ['name' => 'house']])->assertNoContent();
    $this->assertDatabaseHas('icons', ['name' => 'house']);
});

it('documents every API operation in modular OpenAPI and resolves local references', function (): void {
    $directory = dirname(base_path()).'/openapi';
    $spec = json_decode(file_get_contents($directory.'/openapi.json'), true, flags: JSON_THROW_ON_ERROR);
    $operations = [];
    foreach ($spec['paths'] as $path => $definition) {
        [$file, $key] = explode('#/', $definition['$ref'], 2);
        $module = json_decode(file_get_contents($directory.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($module[$key] as $method => $operation) {
            $operations[] = strtoupper($method).' api/v1'.$path;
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
    $this->getJson(mobileApi('workspace?organization_id='.$first->id))->assertOk()->assertJsonPath('activeOrganizationId', $first->id);
    $this->postJson(mobileApi('organizations/'.$first->id.'/roles'), ['organization_id' => $second->id, 'name' => 'Reader', 'permission_ids' => [$permission->id]])->assertConflict();
    $this->postJson(mobileApi('organizations/'.$second->id.'/roles'), ['organization_id' => $second->id, 'name' => 'Reader', 'permission_ids' => []])->assertForbidden();
    $this->postJson(mobileApi('organizations/'.$first->id.'/roles'), ['organization_id' => $first->id, 'name' => 'Reader', 'permission_ids' => [$permission->id]])->assertNoContent();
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
