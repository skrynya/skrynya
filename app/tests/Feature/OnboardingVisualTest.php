<?php

use App\Models\General\Icon;
use App\Onboarding\AccountStep;
use App\Onboarding\CatalogStep;
use App\Onboarding\ItemCatalogStep;
use App\Onboarding\OrganizationStep;
use App\Onboarding\StorageCatalogStep;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;

it('renders only a read-only local onboarding visual preview', function (): void {
    $brands = json_decode(file_get_contents(database_path('data/brands.json')), true, flags: JSON_THROW_ON_ERROR);
    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('onboarding/Index')
        ->where('steps', ['account', 'catalog', 'organization', 'storage_catalog', 'item_catalog'])
        ->has('catalog.uk.countries', 111)
        ->has('catalog.en.currencies', 89)
        ->has('catalog.uk.groups', 11)
        ->where('catalog.uk.groups.0.icon', 'scale')
        ->where('catalog.uk.groups.0.options.0.icon', 'scale')
        ->where('catalog.uk.groups.0.options.0.color', '#0284c7')
        ->where('catalog.uk.groups.1.icon', 'boxes')
        ->has('catalog.uk.groups.1.options', 19)
        ->where('catalog.uk.groups.1.options.0.icon', 'boxes')
        ->where('catalog.uk.groups.2.key', 'icons')
        ->where('catalog.uk.groups.2.label', 'Іконки')
        ->has('catalog.uk.groups.2.options', 96)
        ->where('catalog.uk.groups.2.options.0.icon', 'warehouse')
        ->where('catalog.uk.groups.6.label', 'Бренди')
        ->has('catalog.uk.groups.6.options', count($brands))
        ->where('catalog.uk.groups.6.options.0.icon', $brands[0]['icon'])
        ->where('catalog.uk.groups.6.options.0.color', $brands[0]['color'])
        ->where('catalog.uk.groups.7.label', 'Категорії')
        ->has('catalog.uk.groups.7.options', 13)
        ->where('catalog.uk.groups.7.options.1.label', 'Електроінструмент')
        ->where('catalog.uk.groups.7.options.1.dependency.value', 'Tools')
        ->where('catalog.uk.groups.3.label', 'Типи контейнерів')
        ->has('catalog.uk.groups.3.options', 2)
        ->where('catalog.uk.groups.3.options.0.label', 'Коробка')
        ->where('catalog.uk.groups.3.options.0.icon', 'box')
        ->where('catalog.uk.groups.3.options.0.color', '#0284c7')
        ->where('catalog.uk.groups.3.options.1.label', 'Пакунок')
        ->where('catalog.uk.groups.3.options.1.icon', 'package')
        ->where('catalog.uk.groups.3.options.1.color', '#d97706')
        ->where('catalog.uk.groups.4.label', 'Типи обладнання')
        ->where('catalog.uk.groups.4.icon', 'archive')
        ->has('catalog.uk.groups.4.options', 4)
        ->where('catalog.uk.groups.4.options.0.label', 'Шафа')
        ->where('catalog.uk.groups.4.options.0.icon', 'archive')
        ->where('catalog.uk.groups.4.options.0.color', '#f59e0b')
        ->where('catalog.uk.groups.4.options.1.icon', 'lock')
        ->where('catalog.uk.groups.4.options.2.icon', 'server')
        ->where('catalog.uk.groups.4.options.3.icon', 'layers')
        ->where('catalog.uk.groups.8.label', 'Типи предметів')
        ->has('catalog.uk.groups.8.options', 9)
        ->where('catalog.uk.groups.8.options.0.label', 'Звичайний')
        ->where('catalog.uk.groups.8.options.3.icon', 'binary')
        ->where('catalog.uk.groups.10.label', 'Кастомні атрибути')
        ->has('catalog.uk.groups.10.options', 17)
        ->where('catalog.uk.groups.10.options.0.icon', 'zap')
        ->where('catalog.uk.groups.0.step', 'catalog')
        ->where('catalog.uk.groups.1.step', 'catalog')
        ->where('catalog.uk.groups.2.step', 'catalog')
        ->where('catalog.uk.groups.3.step', 'storage_catalog')
        ->where('catalog.uk.groups.4.step', 'storage_catalog')
        ->where('catalog.uk.groups.6.step', 'item_catalog')
        ->where('catalog.uk.groups.7.step', 'item_catalog')
        ->where('catalog.uk.groups.8.step', 'item_catalog')
        ->where('catalog.uk.groups.9.step', 'item_catalog')
        ->where('catalog.uk.groups.10.step', 'item_catalog')
        ->where('catalog.uk.groups.9.label', 'Теги')
        ->has('catalog.uk.groups.9.options', 12)
        ->where('catalog.uk.groups.9.options.0.label', 'Посилений')
        ->where('catalog.uk.groups.9.options.0.icon', 'flame')
        ->where('catalog.uk.groups.5.step', 'storage_catalog')
        ->where('catalog.uk.groups.5.label', 'Шаблони друку')
        ->where('catalog.uk.groups.5.icon', 'printer')
        ->has('catalog.uk.groups.5.options', 3)
        ->where('catalog.en.groups.5.options.0.label', 'Container set (1 large + 4 QR)')
        ->where('copy.uk.stages.catalog.label', 'Глобальні')
        ->missing('copy.uk.stages.localization')
        ->where('copy.uk.stages.account.title', 'Створіть адміністратора')
        ->where('copy.en.stages.account.title', 'Create an administrator'));

    expect(Country::count())->toBe(0)->and(Currency::count())->toBe(0)->and(Icon::count())->toBe(0);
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
        OrganizationStep::class,
        CatalogStep::class,
        AccountStep::class,
        StorageCatalogStep::class,
        ItemCatalogStep::class,
    ]]);

    $this->get(route('onboarding.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('steps', ['organization', 'catalog', 'account', 'storage_catalog', 'item_catalog'])
        ->where('copy.en.stages.catalog.title', 'Global reference data')
        ->where('copy.en.stages.organization.title', 'Set up your organization'));
});
