<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists only the current user mobile tokens without secrets and revokes only those tokens', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $phone = $user->createToken('Phone', ['mobile'], now()->addHour());
    $expired = $user->createToken('Old phone', ['mobile'], now()->subMinute());
    $nonMobile = $user->createToken('Other client', ['other'], now()->addHour());
    $foreign = $other->createToken('Foreign phone', ['mobile'], now()->addHour());
    $this->actingAs($user)->get(route('mobile-tokens.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('settings/MobileTokens')
        ->where('tokens.total', 2)
        ->where('tokens.data.0.name', 'Old phone')
        ->where('tokens.data.0.expired', true)
        ->where('tokens.data.1.id', $phone->accessToken->id)
        ->where('tokens.data.1.expired', false)
        ->missing('tokens.data.0.token')
        ->missing('tokens.data.1.token')
        ->missing('tokens.data.1.abilities')
        ->where('deleteDialog.confirmLabelKey', 'mobile_tokens.revoke'));
    // Both nonmobile and foreign tokens remain outside the web revocation scope.
    $this->delete(route('mobile-tokens.destroy', $nonMobile->accessToken->id))->assertNotFound();
    $this->delete(route('mobile-tokens.destroy', $foreign->accessToken->id))->assertNotFound();
    $this->delete(route('mobile-tokens.destroy', $phone->accessToken->id))->assertRedirect(route('mobile-tokens.index'));
    expect($user->tokens()->whereKey($phone->accessToken->id)->exists())->toBeFalse()
        ->and($user->tokens()->whereKey($nonMobile->accessToken->id)->exists())->toBeTrue()
        ->and($other->tokens()->whereKey($foreign->accessToken->id)->exists())->toBeTrue()
        ->and($user->tokens()->whereKey($expired->accessToken->id)->exists())->toBeTrue();
    $this->assertAuthenticatedAs($user);
    // Bearer authentication must fail after web revocation, independent of the web session.
    $this->post(route('logout'));
    $this->withToken($phone->plainTextToken)->getJson('http://api.skrynya.test/api/v1/me')->assertUnauthorized();
});

it('allows revocation without verified email but never without a web session', function () {
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('Phone', ['mobile'], now()->addHour());
    $this->get(route('mobile-tokens.index'))->assertRedirect('/login');
    $this->delete(route('mobile-tokens.destroy', $token->accessToken->id))->assertRedirect('/login');
    $this->actingAs($user)->get(route('mobile-tokens.index'))->assertOk();
    $this->delete(route('mobile-tokens.destroy', $token->accessToken->id))->assertRedirect(route('mobile-tokens.index'));
    expect($user->tokens()->count())->toBe(0);
});
