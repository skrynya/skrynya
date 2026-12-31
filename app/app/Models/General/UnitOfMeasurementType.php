<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Onboarding\CatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
#[DeleteConfirmation(
    titleKey: 'system_settings.dialogs.unit-types.delete',
    descriptionKey: 'system_settings.delete_confirm',
    noticeKeys: ['system_settings.delete_notice'],
)]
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
#[FormField('name', new Components\Input, labelKey: 'system_settings.fields.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'system_settings.fields.code', order: 20, required: true, props: ['maxlength' => 255])]
#[FormField('description', new Components\Input, labelKey: 'system_settings.fields.description', order: 30, translatable: true, props: ['maxlength' => 2000])]
#[FormField('icon', new Components\IconPicker, labelKey: 'system_settings.fields.icon', order: 40, required: true, props: ['fallback' => 'scale'])]
#[FormField('color', new Components\Color, labelKey: 'system_settings.fields.color', order: 50, required: true)]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'system_settings.fields.is_active', order: 60, required: true)]
#[UseResource(AttributeResource::class)]
#[ResourceField('id', cast: ResourceCast::Integer)]
#[ResourceField('name')]
#[ResourceField('translated_name')]
#[ResourceField('code')]
#[ResourceField('description')]
#[ResourceField('translated_description')]
#[ResourceField('icon')]
#[ResourceField('color')]
#[ResourceField('is_active')]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'code'])]
#[SearchableTranslations(['name', 'friendly_name'])]
class UnitOfMeasurementType extends Model
{
    use DatabaseSearchable, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    /** @return HasMany<UnitOfMeasurement, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(UnitOfMeasurement::class, 'unit_of_measurement_type_id');
    }

    /** @return HasMany<UnitOfMeasurement, $this> */
    public function legacyUnits(): HasMany
    {
        return $this->hasMany(UnitOfMeasurement::class, 'unit_type', 'code');
    }
}
