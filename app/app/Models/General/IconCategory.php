<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property string $name
 * @property array<string, mixed>|null $extra
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('icon_categories')]
#[Fillable(['name', 'extra'])]
class IconCategory extends Model
{
    use HasExtraData, HasShortflakeId;

    protected $attributes = ['extra' => '{}'];
}
