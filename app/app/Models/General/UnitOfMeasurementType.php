<?php

namespace App\Models\General;

use App\Onboarding\CatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string $icon
 * @property string $color
 * @property string|null $badge_class
 * @property bool $is_active
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property-read string $translated_name
 * @property-read string|null $translated_description
 * @property-read Collection<int, UnitOfMeasurement> $units
 */
#[Table('unit_of_measurement_types')]
#[Fillable(['name', 'code', 'description', 'icon', 'color', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
#[ExtraField('badge_class', cast: 'string')]
#[ExtraField('is_active', cast: 'boolean', default: true)]
#[OnboardingPreset(
    step: CatalogStep::POSITION,
    file: 'data/unit_of_measurement_types.json',
    key: 'code',
    group: 'unit_types',
    icon: 'scale',
)]
class UnitOfMeasurementType extends Model
{
    use HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    /** @return HasMany<UnitOfMeasurement, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(UnitOfMeasurement::class, 'unit_of_measurement_type_id');
    }
}
