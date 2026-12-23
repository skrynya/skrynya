<?php

use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;

it('renders only a read-only local onboarding visual preview', function (): void {
    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('onboarding/Index')
        ->where('steps', ['account', 'organization', 'localization'])
        ->has('catalog.uk.countries', 111)
        ->has('catalog.en.currencies', 89)
        ->where('copy.uk.stages.account.title', 'Створіть адміністратора')
        ->where('copy.en.stages.account.title', 'Create an administrator'));

    expect(Country::count())->toBe(0)->and(Currency::count())->toBe(0);
    $this->post('/onboarding', ['name' => 'Test'])->assertMethodNotAllowed();
});

it('exposes the real page during configured onboarding but not the development preview on production', function (): void {
    config(['onboarding.enabled' => true]);
    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->whereNot('setup', null));
    config(['onboarding.enabled' => false]);
    $this->app->instance('env', 'production');
    try {
        $this->get(route('onboarding.show'))->assertNotFound();
    } finally {
        $this->app->instance('env', 'testing');
    }
});

it('uses the configured step ordering for the UI without changing translations', function (): void {
    config(['onboarding.steps' => [
        App\Onboarding\AccountStep::class,
        Skrynya\Laravel\LocalizationData\Onboarding\LocalizationDataStep::class,
        App\Onboarding\OrganizationStep::class,
    ]]);

    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('steps', ['account', 'localization', 'organization'])
        ->where('copy.en.stages.localization.title', 'Initial data')
        ->where('copy.en.stages.organization.title', 'Set up your organization'));
});
