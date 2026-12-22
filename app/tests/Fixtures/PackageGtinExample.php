<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Gtin\Gtin;

final class PackageGtinExample extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    public $incrementing = false;

    protected function casts(): array
    {
        return ['ean' => Gtin::class];
    }
}
