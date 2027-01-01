<?php

namespace App\Models\Storage;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Onboarding\StorageCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string $icon
 * @property string $color
 * @property string|null $badge_class
 * @property bool $is_active
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string|null $translated_description
 * @property-read Organization $organization
 * @property-read Collection<int, Equipment> $equipments
 */
#[DeleteConfirmation(titleKey: 'catalog.equipment_type.delete_title', descriptionKey: 'catalog.equipment_type.delete_confirm', noticeKeys: ['catalog.equipment_type.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('code')]
#[ResourceField('icon')]
#[ResourceField('color')]
#[ResourceField('is_active')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('description', source: 'translated_description', detail: true)]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'code', 'description'])]
#[SearchableTranslations(['name', 'description'])]
#[FormField('name', new Components\Input, labelKey: 'catalog.fields.name', order: 10, group: 'general', required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'catalog.fields.code', order: 20, group: 'general', required: true, props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'location.fields.description', order: 30, group: 'general', translatable: true, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('color', new Components\Color, labelKey: 'catalog.fields.color', order: 40, group: 'appearance', required: true)]
#[FormField('icon', new Components\IconPicker, labelKey: 'catalog.fields.icon', order: 50, group: 'appearance', required: true, props: ['fallback' => 'archive'])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 60, group: 'configuration')]
#[Table('equipment_types')]
#[Fillable(['name', 'code', 'description', 'icon', 'color', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
#[ExtraField('badge_class', cast: 'string')]
#[ExtraField('is_active', cast: 'boolean', default: true)]
#[OnboardingPreset(step: StorageCatalogStep::POSITION, file: 'data/equipment_types.json', key: 'code', group: 'equipment_types', icon: 'archive')]
class EquipmentType extends Model
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'color' => '#64748b', 'icon' => 'archive'];

    public function isInUse(): bool
    {
        return $this->equipments()->exists() || Equipment::query()->where('organization_id', $this->organization_id)->whereNull('equipment_type_id')->where('type', $this->getOriginal('code'))->exists();
    }

    /** @return HasMany<Equipment, $this> */
    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'equipment_type_id');
    }
}
