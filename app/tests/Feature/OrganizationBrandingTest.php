<?php

use App\Models\Permission;
use App\Models\User;
use App\Models\Values\Theme;
use App\Services\Organizations\OrganizationWriter;
use App\Settings\AppearanceSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Facades\Settings;
use Tests\Support\ApiContractShape;

function brandingAdmin(): User
{
    $user = User::factory()->create();
    foreach (['organizations.view', 'organizations.edit', 'organizations.create', 'settings.view', 'settings.edit'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }

    return $user;
}

it('uses the selected organization accent and the persisted global fallback', function (): void {
    $user = brandingAdmin();
    $first = app(OrganizationWriter::class)->create($user, ['name' => 'First', 'accent_color' => '#bb2244']);
    $second = app(OrganizationWriter::class)->create($user, ['name' => 'Second']);
    $this->actingAs($user)->patch(route('system-settings.accent.update'), ['accent_color' => '#22AA44'])->assertRedirect(route('system-settings.index'));
    expect(Settings::get(AppearanceSettings::ACCENT))->toBe('#22aa44');

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.accent.global', '#22aa44')
        ->where('workspace.accent.effective', '#bb2244')
        ->where('workspace.accent.canEditGlobal', true));

    $this->post(route('organization.select'), ['organization_id' => $second->id])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.accent.effective', '#22aa44'));
    $this->patch(route('organizations.update', $second), ['name' => $second->name, 'accent_color' => '#5522DD'])->assertRedirect();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.accent.effective', '#5522dd'));
    expect($first->fresh()->getExtraKey('accent_color'))->toBe('#bb2244');

    $this->patch(route('organizations.update', $second), ['name' => $second->name, 'accent_color' => null])->assertRedirect();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.accent.effective', '#22aa44'));
    $this->patch(route('system-settings.accent.update'), ['accent_color' => null])->assertRedirect();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.accent.effective', null));
});

it('requires global permissions and rejects arbitrary CSS values', function (): void {
    $admin = brandingAdmin();
    $organization = app(OrganizationWriter::class)->create($admin, ['name' => 'Protected']);
    $user = User::factory()->create();
    $organization->users()->attach($user);
    $this->actingAs($user)->patchJson(route('system-settings.accent.update'), ['accent_color' => '#00ff00'])->assertForbidden();
    $this->patchJson(route('organizations.update', $organization), ['name' => 'Protected', 'accent_color' => '#00ff00'])->assertForbidden();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.accent.canEditGlobal', false));
    $this->actingAs($admin)->patchJson(route('system-settings.accent.update'), ['accent_color' => 'red;display:none'])->assertUnprocessable()->assertJsonValidationErrors('accent_color');
    $this->patchJson(route('organizations.update', $organization), ['name' => 'Protected', 'accent_color' => 'url(https://example.test)'])->assertUnprocessable()->assertJsonValidationErrors('accent_color');
    expect($organization->fresh()->getExtraKey('accent_color'))->toBeNull();
});

it('persists a separate raster QR logo for each organization without exposing it in the switcher', function (): void {
    $admin = brandingAdmin();
    $manager = ImageManager::usingDriver(Driver::class);
    $brand = 'data:image/png;base64,'.base64_encode((string) $manager->createImage(4, 4)->fill('#ff0000')->encode(new PngEncoder));
    $qr = 'data:image/png;base64,'.base64_encode((string) $manager->createImage(4, 4)->fill('#0000ff')->encode(new PngEncoder));

    $this->actingAs($admin)->post(route('organizations.store'), ['name' => 'First', 'logo' => $brand, 'qr_logo' => $qr])->assertRedirect();
    $first = Organization::sole();
    $second = app(OrganizationWriter::class)->create($admin, ['name' => 'Second']);
    $first->refresh();
    $brandStored = $first->getExtraKey('logo');
    $qrStored = $first->getExtraKey('qr_logo');
    expect($brandStored)->toStartWith('data:image/png;base64,')
        ->and($qrStored)->toStartWith('data:image/png;base64,')
        ->and($brandStored)->not->toBe($qrStored)
        ->and($second->getExtraKey('qr_logo'))->toBeNull();
    $this->get(route('organizations.show', $first))->assertInertia(fn (Assert $page) => $page
        ->where('organization.qrLogo', $qrStored)
        ->missing('workspace.organizations.0.qrLogo'));
    $this->patchJson(route('organizations.update', $first), ['name' => $first->name, 'qr_logo' => 'data:image/svg+xml;base64,abc'])->assertUnprocessable()->assertJsonValidationErrors('qr_logo');
    $this->patch(route('organizations.update', $first), ['name' => $first->name, 'qr_logo' => null])->assertRedirect();
    expect($first->fresh()->getExtraKey('logo'))->toBe($brandStored)
        ->and($first->fresh()->getExtraKey('qr_logo'))->toBeNull();
});

it('places global settings in the system directory and separates view and edit permissions', function (): void {
    $viewer = User::factory()->create();
    $viewer->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'settings.view', 'guard_name' => 'web']));

    $this->actingAs($viewer)->get(route('system-settings.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('system-settings/Index')
        ->where('workspace.accent.canEditGlobal', false)
        ->where('workspace.groups.0.items.1.key', 'system_settings')
        ->where('workspace.groups.0.items.1.href', '/system-settings'));
    $this->patchJson(route('system-settings.accent.update'), ['accent_color' => '#123456'])->assertForbidden();

    $ordinary = User::factory()->create();
    $this->actingAs($ordinary)->get(route('system-settings.index'))->assertForbidden();
    $this->get(route('appearance.edit'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('settings/Appearance'));
    $this->patchJson('/settings/appearance/accent', ['accent_color' => '#123456'])->assertNotFound();
    expect(Settings::get(AppearanceSettings::ACCENT))->toBeNull();
});

it('stores typed light and dark theme palettes and inherits each missing color independently', function (): void {
    $admin = brandingAdmin();
    $first = app(OrganizationWriter::class)->create($admin, ['name' => 'First', 'accent_color' => '#bb2244']);
    $second = app(OrganizationWriter::class)->create($admin, ['name' => 'Second']);
    $this->actingAs($admin)->patch(route('system-settings.theme.update'), ['theme' => [
        'light' => ['accent' => '#123ABC', 'text' => '#222222', 'success' => '#136622', 'surface' => '#F8FAFC', 'on_fill' => '#FFFFFF'],
        'dark' => ['accent' => '#9ABCDE', 'error' => '#fe8899', 'destructive' => '#f000cc', 'warning' => '#cffee1', 'info' => '#abcdef'],
    ]])->assertRedirect(route('system-settings.index'));
    expect(Settings::get(AppearanceSettings::THEME)['light']['accent'])->toBe('#123abc')
        ->and(AppearanceSettings::globalTheme()->dark->accent)->toBe('#9abcde');
    $this->patch(route('organizations.update', $first), ['name' => 'First', 'theme' => ['light' => ['accent' => null, 'success' => '#992211'], 'dark' => ['incremental' => '#123456']]])->assertSessionHasErrors('theme.dark');
    $this->patch(route('organizations.update', $first), ['name' => 'First', 'theme' => [
        'light' => ['accent' => null, 'success' => '#992211'],
        'dark' => ['accent' => '#fedcba', 'surface' => '#172033', 'on_fill' => '#eeeeee'],
    ]])->assertSessionHasNoErrors();
    expect($first->fresh()->getExtraKey('theme')['light']['success'])->toBe('#992211')
        ->and($first->fresh()->getExtraKey('accent_color'))->toBeNull();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.theme.effective.light.accent', '#123abc')
        ->where('workspace.theme.effective.light.text', '#222222')
        ->where('workspace.theme.effective.light.surface', '#f8fafc')
        ->where('workspace.theme.effective.light.on_fill', '#ffffff')
        ->where('workspace.theme.effective.dark.surface', '#172033')
        ->where('workspace.theme.effective.dark.on_fill', '#eeeeee')
        ->where('workspace.theme.effective.light.success', '#992211')
        ->where('workspace.theme.effective.dark.accent', '#fedcba')
        ->where('workspace.theme.effective.dark.error', '#fe8899')
        ->where('workspace.theme.effective.dark.destructive', '#f000cc')
        ->where('workspace.theme.effective.dark.warning', '#cffee1')
        ->where('workspace.theme.effective.dark.info', '#abcdef'));
    $this->post(route('organization.select'), ['organization_id' => $second->id])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('workspace.theme.effective.light.success', '#136622')
        ->where('workspace.theme.effective.dark.accent', '#9abcde')
        ->where('workspace.theme.effective.dark.surface', '#1f2937')
        ->where('workspace.theme.effective.dark.on_fill', null));
    $this->patch(route('system-settings.theme.update'), ['theme' => ['dark' => ['error' => null]]])->assertSessionHasNoErrors();
    expect(AppearanceSettings::globalTheme()->dark->error)->toBeNull()
        ->and(AppearanceSettings::globalTheme()->dark->accent)->toBe('#9abcde');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.theme.effective.dark.error', Theme::defaults()->dark->error));
});

it('validates nested theme colors and respects global and organization edit permissions', function (): void {
    $admin = brandingAdmin();
    $org = app(OrganizationWriter::class)->create($admin, ['name' => 'Protected theme']);
    $this->actingAs($admin)->patchJson(route('system-settings.theme.update'), ['theme' => ['dark' => ['error' => 'red;display:none', 'surface' => 'transparent', 'on_fill' => 'blue']]])->assertUnprocessable()->assertJsonValidationErrors(['theme.dark.error', 'theme.dark.surface', 'theme.dark.on_fill']);
    $this->patchJson(route('organizations.update', $org), ['name' => $org->name, 'theme' => ['light' => ['background' => '#000000']]])->assertUnprocessable()->assertJsonValidationErrors('theme.light');
    $user = User::factory()->create();
    $org->users()->attach($user);
    $this->actingAs($user)->patchJson(route('system-settings.theme.update'), ['theme' => ['light' => ['accent' => '#abcdef']]])->assertForbidden();
    $this->patchJson(route('organizations.update', $org), ['name' => $org->name, 'theme' => ['light' => ['accent' => '#abcdef']]])->assertForbidden();
});

it('exposes the JSON settings and effective palette through the mobile API without expanding organization lists', function (): void {
    $admin = brandingAdmin();
    $org = app(OrganizationWriter::class)->create($admin, ['name' => 'API organization']);
    $this->withToken($admin->createToken('theme-phone', ['mobile'], now()->addHour())->plainTextToken);
    $base = 'http://api.skrynya.test/api/v1';
    $response = $this->patchJson($base.'/system-settings/theme', ['theme' => ['light' => ['accent' => '#123456'], 'dark' => ['warning' => '#ffeecc', 'surface' => '#172033', 'on_fill' => '#222222']]])->assertOk();
    ApiContractShape::assert($response, '/system-settings/theme', 'patch');
    ApiContractShape::assert($this->getJson($base.'/system-settings/theme')->assertOk()->assertJsonPath('data.theme.light.accent', '#123456'), '/system-settings/theme');
    $this->patchJson($base.'/organizations/'.$org->id, ['theme' => ['light' => ['info' => '#224466']]])->assertOk()->assertJsonPath('data.theme.light.info', '#224466');
    ApiContractShape::assert($this->getJson($base.'/organizations/'.$org->id)->assertOk(), '/organizations/{organization}');
    $this->getJson($base.'/organizations')->assertOk()->assertJsonMissingPath('data.0.theme');
    ApiContractShape::assert($this->getJson($base.'/workspace?organization_id='.$org->id)->assertOk()->assertJsonPath('data.theme.light.info', '#224466')->assertJsonPath('data.theme.dark.warning', '#ffeecc')->assertJsonPath('data.theme.dark.surface', '#172033')->assertJsonPath('data.theme.dark.on_fill', '#222222'), '/workspace');
});
