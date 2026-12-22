<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;

#[ExtraField('display_mode', cast: 'string')]
#[ExtraField('priority', cast: 'int', default: 0)]
class PackageExtraExample extends Model
{
    use HasExtraData, HasTranslations;

    protected $table = 'brands';

    public $incrementing = false;

    protected $guarded = [];
}
