<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Thickness;

final class PackageMeasurementsExample extends Model
{
    protected $table = 'equipments';

    protected $guarded = [];

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'dimension' => Dimension::class,
            'thickness' => Thickness::class,
        ];
    }
}
