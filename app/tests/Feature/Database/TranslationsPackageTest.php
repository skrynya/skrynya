<?php

use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Fixtures\PackageTranslationExample;

it('stores translated entity attributes using the package on the real PostgreSQL schema', function (): void {
    $organization = Organization::factory()->create();
    $brand = PackageTranslationExample::create([
        'id' => app(Shortflake::class)->next(),
        'organization_id' => $organization->id,
        'name' => 'Tool',
    ]);

    $brand->setTranslation('name', 'uk', 'Інструмент')->save();
    $brand->refresh();

    expect($brand->name)->toBe('Tool')
        ->and($brand->getTranslation('name', 'uk'))->toBe('Інструмент')
        ->and($brand->getTranslations())->toBe(['uk' => ['name' => 'Інструмент']]);
});
