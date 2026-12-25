<?php

use App\Http\Resources\Api\V1;
use App\Models\Floor\Floor;
use App\Models\General;
use App\Models\Location\Location;

it('resolves native resource attributes on application models', function (string $model, string $resource) {
    expect((new $model)->toResource())->toBeInstanceOf($resource);
})->with([
    [Location::class, V1\LocationResource::class],
    [Floor::class, V1\FloorResource::class],
    [General\Country::class, V1\CountryResource::class],
    [General\Currency::class, V1\CurrencyResource::class],
    [General\Icon::class, V1\IconResource::class],
    [General\UnitOfMeasurement::class, V1\UnitOfMeasurementResource::class],
    [General\UnitOfMeasurementType::class, V1\UnitOfMeasurementTypeResource::class],
]);
