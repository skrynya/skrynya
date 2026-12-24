<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('security page is displayed', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);
    Features::passkeys([
        'confirmPassword' => true,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManagePasskeys', true)
            ->where('passkeyDeleteDialog.titleKey', 'security.remove_passkey_title')
            ->where('passkeyDeleteDialog.passwordLabelKey', null)
            ->where('passkeyDeleteDialog.icon', 'key-round')
            ->where('passkeys', [])
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', false),
        );
});

test('security page requires password confirmation when enabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->create();

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $response = $this->actingAs($user)
        ->get(route('security.edit'));

    $response->assertRedirect(route('password.confirm'));
});

test('security page renders without two factor when feature is disabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManagePasskeys', false)
            ->where('passkeyDeleteDialog', null)
            ->where('passkeys', [])
            ->where('canManageTwoFactor', false)
            ->missing('twoFactorEnabled')
            ->missing('requiresConfirmation'),
        );
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

test('passkey deletion keeps password confirmation and owner authorization', function () {
    $this->skipUnlessFortifyHas(Features::passkeys());

    $user = User::factory()->create();
    $other = User::factory()->create();
    $ownKey = $user->passkeys()->create([
        'name' => 'Own key', 'credential_id' => 'own-key-test', 'credential' => [],
    ]);
    $otherKey = $other->passkeys()->create([
        'name' => 'Other key', 'credential_id' => 'other-key-test', 'credential' => [],
    ]);

    $this->actingAs($user)
        ->delete(route('passkey.destroy', $ownKey->id))
        ->assertRedirect(route('password.confirm'));
    $this->assertModelExists($ownKey);

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $otherKey->id))
        ->assertForbidden();
    $this->assertModelExists($otherKey);

    $this->from(route('security.edit'))
        ->delete(route('passkey.destroy', $ownKey->id))
        ->assertRedirect(route('security.edit'));
    $this->assertModelMissing($ownKey);
    $this->assertModelExists($otherKey);
});
