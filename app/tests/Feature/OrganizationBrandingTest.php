<?php

use App\Models\Permission;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use App\Settings\AppearanceSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Facades\Settings;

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
