<?php

namespace App\Models\General;

use App\Onboarding\CatalogStep;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property string $name
 * @property array<string, mixed>|null $extra
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('icons')]
#[Fillable(['name', 'extra'])]
#[OnboardingPreset(step: CatalogStep::POSITION, file: 'data/icons.json', key: 'name', group: 'icons', icon: 'image')]
class Icon extends Model
{
    use HasExtraData, HasShortflakeId;

    protected $attributes = ['extra' => '{}'];
}
