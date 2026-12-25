<?php

use App\Models\Floor\Floor;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Location\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Engines\DatabaseEngine;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;

it('creates trigram indexes matching every current translated search selector', function (): void {
    $indexes = DB::table('pg_indexes')
        ->whereIn('indexname', ['locations_search_trgm_idx', 'floors_search_trgm_idx'])
        ->pluck('indexdef', 'indexname');

    expect($indexes)->toHaveCount(2);
    foreach ($indexes as $definition) {
        expect($definition)->toContain('USING gin', 'gin_trgm_ops', "'uk'", "'en'");
    }

    $location = new Location;
    $locationSearch = $location->newQuery()->where(function (Builder $query) use ($location): void {
        foreach (array_keys($location->toSearchableArray()) as $selector) {
            $query->orWhere($location->qualifyColumn($selector), 'ilike', '%unique-translation%');
        }
    });
    $floorSearch = Floor::query()->where('translations->uk->display_label', 'ilike', '%unique-translation%');

    // Small test databases normally prefer a sequential scan. This proves that
    // the actual Eloquent expressions are eligible for the intended GIN index.
    DB::statement('SET LOCAL enable_seqscan = off');
    try {
        foreach ([[$locationSearch, 'locations_search_trgm_idx'], [$floorSearch, 'floors_search_trgm_idx']] as [$query, $index]) {
            $plan = DB::select('EXPLAIN (FORMAT JSON) '.$query->toSql(), $query->getBindings());
            expect(json_encode($plan))->toContain($index);
        }
    } finally {
        DB::statement('SET LOCAL enable_seqscan = on');
    }
});

it('preserves every searchable model field and searches all configured locales independently of UI locale', function (): void {
    $locales = array_keys(config('locales.available'));
    expect(config('database_search.locales'))->toBe($locales);
    $models = [
        Location::class => [['name', 'code', 'location', 'description'], ['name', 'description']],
        Country::class => [['name', 'code', 'iso3', 'capital', 'phone_code'], ['name', 'friendly_name', 'capital']],
        Currency::class => [['name', 'code', 'sign'], ['name', 'friendly_name']],
        UnitOfMeasurement::class => [['name', 'short_name', 'unit_type'], ['name', 'friendly_name', 'short_name']],
        UnitOfMeasurementType::class => [['name', 'code'], ['name', 'friendly_name']],
        Icon::class => [['name'], []],
    ];
    $original = app()->getLocale();
    try {
        foreach ($locales as $locale) {
            app()->setLocale($locale);
            foreach ($models as $class => [$columns, $translations]) {
                $model = new $class;
                $selectors = [...$columns, ...($translations === [] ? [] : SearchSelectors::translations($translations, $locales))];
                expect(array_keys($model->toSearchableArray()))->toBe($selectors);
                expect($model->searchableUsing())->toBeInstanceOf(DatabaseEngine::class);
            }
        }
    } finally {
        app()->setLocale($original);
    }
});
