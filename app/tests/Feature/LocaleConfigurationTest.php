<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config(['locales.available' => [
        'en' => ['label' => 'English', 'flag' => 'GB'],
        'fr' => ['label' => 'Français', 'flag' => 'FR'],
    ]]);
});

it('uses the configured languages and fallback translations in onboarding', function (): void {
    app()->setLocale('fr');

    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('initialLocale', 'fr')
        ->where('localization.locale', 'fr')
        ->where('localization.available.1.code', 'fr')
        ->where('localization.available.1.label', 'Français')
        ->where('localization.available.1.flag', 'FR')
        ->where('copy.fr.stages.account.title', 'Create an administrator')
        ->has('catalog.fr.countries', 111)
        ->missing('copy.uk')
        ->missing('catalog.uk'));
});

it('validates the organization language against the global configuration', function (): void {
    config(['onboarding.enabled' => true]);

    $this->postJson('/onboarding/steps/organization/validate', [
        'data' => ['name' => 'Test Organization', 'locale' => 'fr'],
    ])->assertOk();
    $this->postJson('/onboarding/steps/organization/validate', [
        'data' => ['name' => 'Test Organization', 'locale' => 'uk'],
    ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
});

it('shares the configured language and uses the authenticated preference throughout the app', function (): void {
    $user = User::factory()->create();
    $user->setExtraKey('locale', 'fr')->save();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('localization.locale', 'fr')
        ->where('localization.available.1.code', 'fr'));
});

it('falls back safely when a saved language is no longer enabled', function (): void {
    $user = User::factory()->create();
    $user->setExtraKey('locale', 'uk')->save();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('localization.locale', 'en'));
});
