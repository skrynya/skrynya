<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;

class PackageTranslationExample extends Model
{
    use HasTranslations;

    protected $table = 'brands';

    public $incrementing = false;

    protected $guarded = [];
}
