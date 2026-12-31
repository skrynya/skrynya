<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Http\Resources\Api\V1\Fields\UnitFractionalQuantityResolver;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Onboarding\CatalogStep;
use App\Services\SystemSettings\UnitTypeOptions;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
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
 * @property bool|null $allows_fractional_quantity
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
#[Fillable(['name', 'short_name', 'icon', 'unit_type', 'unit_of_measurement_type_id', 'translations', 'extra', 'allows_fractional_quantity'])]
#[Appends(['translated_name', 'translated_short_name'])]
#[ExtraField('allows_fractional_quantity', cast: 'boolean')]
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
#[FormField('allows_fractional_quantity', new Components\SwitchInput, labelKey: 'system_settings.fields.allows_fractional_quantity', order: 50)]
#[UseResource(AttributeResource::class)]
#[ResourceField('id', cast: ResourceCast::Integer)]
#[ResourceField('name')]
#[ResourceField('translated_name')]
#[ResourceField('short_name')]
#[ResourceField('translated_short_name')]
#[ResourceField('icon')]
#[ResourceField('unit_of_measurement_type_id')]
#[ResourceField('allows_fractional_quantity', resolver: UnitFractionalQuantityResolver::class)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'short_name', 'unit_type'])]
#[SearchableTranslations(['name', 'friendly_name', 'short_name'])]
class UnitOfMeasurement extends Model
{
    use DatabaseSearchable, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    public function allowsFractionalQuantity(): bool
    {
        return $this->allows_fractional_quantity ?? $this->unit_type !== 'quantity';
    }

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

    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'unit_of_measurement_id');
    }

    /** @return HasMany<CustomAttribute, $this> */
    public function customAttributes(): HasMany
    {
        return $this->hasMany(CustomAttribute::class, 'unit_of_measurement_id');
    }
}
