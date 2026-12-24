<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Onboarding\CatalogStep;
use App\Services\SystemSettings\UnitTypeOptions;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property string $name
 * @property string|null $short_name
 * @property string|null $icon
 * @property string $unit_type
 * @property int|null $unit_of_measurement_type_id
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property-read string $translated_name
 * @property-read string|null $translated_short_name
 * @property-read UnitOfMeasurementType|null $unitType
 */
#[DeleteConfirmation(
    titleKey: 'system_settings.dialogs.units.delete',
    descriptionKey: 'system_settings.delete_confirm',
    noticeKeys: ['system_settings.delete_notice'],
)]
#[Table('unit_of_measurements')]
#[Fillable(['name', 'short_name', 'icon', 'unit_type', 'unit_of_measurement_type_id', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_short_name'])]
#[OnboardingPreset(
    step: CatalogStep::POSITION,
    file: 'data/units_of_measurement.json',
    key: 'short_name',
    group: 'units',
    after: UnitOfMeasurementType::class,
    icon: 'boxes',
)]
#[FormField('name', new Components\Input, labelKey: 'system_settings.fields.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('short_name', new Components\Input, labelKey: 'system_settings.fields.short_name', order: 20, translatable: true, props: ['maxlength' => 50])]
#[FormField('icon', new Components\IconPicker, labelKey: 'system_settings.fields.icon', order: 30, props: ['fallback' => 'ruler'])]
#[FormField('unit_of_measurement_type_id', new Components\Select, labelKey: 'system_settings.fields.unit_type', order: 40, placeholderKey: 'system_settings.select_type', optionsProvider: UnitTypeOptions::class)]
class UnitOfMeasurement extends Model
{
    use HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    public function getTranslatedShortNameAttribute(): ?string
    {
        $value = $this->getTranslation('short_name');

        return is_string($value) && $value !== '' ? $value : $this->short_name;
    }

    /** @return BelongsTo<UnitOfMeasurementType, $this> */
    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurementType::class, 'unit_of_measurement_type_id');
    }
}
