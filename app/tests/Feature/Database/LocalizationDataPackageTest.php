<?php

use App\Onboarding\CatalogStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\LocalizationData\Onboarding\LocalizationDataStep;
use Skrynya\Laravel\LocalizationData\ReferenceDataSeeder;
use Skrynya\Laravel\Onboarding\Onboarding;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;

it('uses package-owned global localization tables with Shortflake identifiers', function (): void {
    foreach (['countries', 'currencies'] as $table) {
        $column = DB::table('information_schema.columns')->where('table_schema', 'public')
            ->where('table_name', $table)->where('column_name', 'id')->first();
        expect($column->data_type)->toBe('bigint')
            ->and($column->column_default)->toBeNull()
            ->and($column->is_identity)->toBe('NO')
            ->and(Schema::hasColumn($table, 'organization_id'))->toBeFalse();
    }

    expect(Schema::hasTable('country_currency'))->toBeTrue()
        ->and(Schema::hasColumn('countries', 'currency_id'))->toBeFalse()
        ->and(Country::count())->toBe(0);
    expect(app(ReferenceDataSeeder::class)->seed(['UA', 'PL']))->toBe(['countries' => 2, 'currencies' => 2, 'links' => 2]);
    $country = Country::whereCode('UA')->firstOrFail();
    $currency = Currency::whereCode('UAH')->firstOrFail();
    expect($country->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and($country->getTranslation('name', 'uk'))->toBe('Україна')
        ->and($currency->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and($country->currencies()->pluck('code')->all())->toBe(['UAH']);

    $organization = Organization::factory()->create();
    $item = app(Shortflake::class)->next();
    DB::table('items')->insert(['id' => $item, 'organization_id' => $organization->id, 'name' => 'Test', 'country_id' => $country->id]);
    $country->delete();
    $this->assertDatabaseHas('items', ['id' => $item, 'organization_id' => $organization->id, 'country_id' => null]);
    expect(Currency::whereCode('UAH')->exists())->toBeTrue();
});

it('uses localization inside the catalog step without registering an extra step or enabling installation globally', function (): void {
    expect(config('onboarding.steps'))->toContain(CatalogStep::class)
        ->and(config('onboarding.steps'))->not->toContain(LocalizationDataStep::class)
        ->and(app(Onboarding::class)->status())->toBe(['status' => 'disabled']);
});
