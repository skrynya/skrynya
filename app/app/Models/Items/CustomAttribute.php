<?php

namespace App\Models\Items;

use App\Enums\Items\CustomAttributeType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\AttributeDefaultInput;
use App\Forms\Components\AttributeOptionList;
use App\Http\Resources\Api\V1\Fields\AttributeGlobalResolver;
use App\Http\Resources\Api\V1\Fields\AttributeOptionsResolver;
use App\Http\Resources\Api\V1\Fields\LoadedRelationIdsResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\General\UnitOfMeasurement;
use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
 * @property CustomAttributeType $type
 * @property list<string>|null $item_types
 * @property list<string>|null $options
 * @property int|null $unit_of_measurement_id
 * @property string|null $default_value
 * @property string $icon
 * @property string|null $description
 * @property bool $is_required
 * @property bool $is_filterable
 * @property bool $is_searchable
 * @property bool $is_active
 * @property int $sort_order
 * @property float|null $min
 * @property float|null $max
 * @property float|null $step
 * @property array<string, string>|null $option_icons
 * @property array<string, string>|null $option_colors
 * @property array<string, string>|null $option_foreground_colors
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read string|null $translated_description
 * @property-read array<string, string> $translated_options
 * @property-read Organization $organization
 * @property-read UnitOfMeasurement|null $unitOfMeasurement
 * @property-read Collection<int, ItemType> $applicableItemTypes
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Tag> $tags
 */
#[DeleteConfirmation(titleKey: 'custom_attribute.delete_title', descriptionKey: 'custom_attribute.delete_confirm', noticeKeys: ['custom_attribute.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('code')]
#[ResourceField('type', cast: ResourceCast::EnumValue)]
#[ResourceField('icon')]
#[ResourceField('is_active')]
#[ResourceField('is_required')]
#[ResourceField('is_filterable')]
#[ResourceField('is_searchable')]
#[ResourceField('is_global', resolver: AttributeGlobalResolver::class)]
#[ResourceField('sort_order')]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('description', detail: true)]
#[ResourceField('translated_description', detail: true)]
#[ResourceField('default_value', detail: true)]
#[ResourceField('unit_of_measurement_id', detail: true)]
#[ResourceField('min', detail: true)]
#[ResourceField('max', detail: true)]
#[ResourceField('step', detail: true)]
#[ResourceField('options', detail: true, resolver: AttributeOptionsResolver::class)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('category_ids', source: 'categories', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[ResourceField('tag_ids', source: 'tags', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[ResourceField('item_type_ids', source: 'applicableItemTypes', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[SearchableColumns(['name', 'code', 'description'])]
#[SearchableTranslations(['name', 'description'])]
#[FormField('name', new Components\Input, labelKey: 'custom_attribute.fields.name', order: 10, group: 'general', required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'custom_attribute.fields.code', order: 20, group: 'general', descriptionKey: 'custom_attribute.code_hint', props: ['maxlength' => 100])]
#[FormField('type', new Components\Select, labelKey: 'custom_attribute.fields.type', order: 30, group: 'general', required: true)]
#[FormField('description', new Components\Textarea, labelKey: 'custom_attribute.fields.description', order: 40, group: 'general', translatable: true, props: ['maxlength' => 2000])]
#[FormField('options', new AttributeOptionList, labelKey: 'custom_attribute.fields.options', order: 50, group: 'configuration', props: ['visibleWhen' => ['field' => 'type', 'values' => ['select', 'multi_select']]])]
#[FormField('min', new Components\Input, labelKey: 'custom_attribute.fields.min', order: 60, group: 'configuration', props: ['visibleWhen' => ['field' => 'type', 'values' => ['number']], 'inputmode' => 'decimal'])]
#[FormField('max', new Components\Input, labelKey: 'custom_attribute.fields.max', order: 61, group: 'configuration', props: ['visibleWhen' => ['field' => 'type', 'values' => ['number']], 'inputmode' => 'decimal'])]
#[FormField('step', new Components\Input, labelKey: 'custom_attribute.fields.step', order: 62, group: 'configuration', props: ['visibleWhen' => ['field' => 'type', 'values' => ['number']], 'inputmode' => 'decimal'])]
#[FormField('unit_of_measurement_id', new Components\Select, labelKey: 'custom_attribute.fields.unit_of_measurement_id', order: 70, group: 'configuration', props: ['visibleWhen' => ['field' => 'type', 'values' => ['number']], 'allowClear' => true, 'optionAvatarFallback' => 'ruler'])]
#[FormField('default_value', new AttributeDefaultInput, labelKey: 'custom_attribute.fields.default_value', order: 80, group: 'configuration', props: ['resetOnChange' => 'type'])]
#[FormField('category_ids', new Components\MultiSelect, labelKey: 'custom_attribute.fields.category_ids', order: 90, group: 'scope', descriptionKey: 'custom_attribute.scope_hint', props: ['optionAvatarFallback' => 'folder'])]
#[FormField('tag_ids', new Components\MultiSelect, labelKey: 'custom_attribute.fields.tag_ids', order: 91, group: 'scope', props: ['optionAvatarFallback' => 'tag'])]
#[FormField('item_type_ids', new Components\MultiSelect, labelKey: 'custom_attribute.fields.item_type_ids', order: 92, group: 'scope', props: ['optionAvatarFallback' => 'layers'])]
#[FormField('is_required', new Components\SwitchInput, labelKey: 'custom_attribute.fields.is_required', order: 100, group: 'configuration')]
#[FormField('is_filterable', new Components\SwitchInput, labelKey: 'custom_attribute.fields.is_filterable', order: 101, group: 'configuration')]
#[FormField('is_searchable', new Components\SwitchInput, labelKey: 'custom_attribute.fields.is_searchable', order: 102, group: 'configuration')]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'custom_attribute.fields.is_active', order: 103, group: 'configuration')]
#[FormField('sort_order', new Components\Number, labelKey: 'custom_attribute.fields.sort_order', order: 110, group: 'configuration', props: ['min' => 0, 'max' => 1000000, 'step' => 1])]
#[FormField('icon', new Components\IconPicker, labelKey: 'custom_attribute.fields.icon', order: 120, group: 'appearance', required: true, props: ['fallback' => 'sliders-horizontal'])]
#[Table('custom_attributes')]
#[Fillable(['name', 'code', 'type', 'item_types', 'options', 'unit_of_measurement_id', 'default_value', 'icon', 'description', 'is_required', 'is_filterable', 'is_searchable', 'is_active', 'sort_order', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural', 'translated_description', 'translated_options'])]
#[ExtraField('min', cast: 'float')]
#[ExtraField('max', cast: 'float')]
#[ExtraField('step', cast: 'float')]
#[ExtraField('option_icons', cast: 'array')]
#[ExtraField('option_colors', cast: 'array')]
#[ExtraField('option_foreground_colors', cast: 'array')]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/custom_attributes.json', key: 'code', group: 'custom_attributes', after: [ItemType::class, Category::class, Tag::class], icon: 'sliders-horizontal')]
class CustomAttribute extends Model
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    public const RESERVED_ITEM_CODES = ['dimension', 'expires_at', 'batch_number', 'serial_number'];

    protected $attributes = ['extra' => '{}', 'icon' => 'sliders-horizontal', 'is_required' => false, 'is_filterable' => true, 'is_searchable' => true, 'is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['type' => CustomAttributeType::class, 'item_types' => 'array', 'options' => 'array', 'is_required' => 'boolean', 'is_filterable' => 'boolean', 'is_searchable' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @param Builder<CustomAttribute> $query
     * @return Builder<CustomAttribute>
     */
    #[Scope]
    protected function itemValues(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNotIn('code', self::RESERVED_ITEM_CODES);
    }

    /** @param Builder<CustomAttribute> $query
     * @return Builder<CustomAttribute>
     */
    #[Scope]
    protected function searchableItemValues(Builder $query): Builder
    {
        return $query->itemValues()->where('is_searchable', true);
    }

    public function isUsableItemAttribute(): bool
    {
        return $this->is_active && ! in_array($this->code, self::RESERVED_ITEM_CODES, true);
    }

    /** @return list<string> */
    public function definitionFields(): array
    {
        return array_values(array_diff($this->getFillable(), ['item_types', 'options', 'extra', 'translations']));
    }

    /** Normalize numeric metadata without replacing unrelated Extra fields.
     *
     * @param  array<string,mixed>  $data
     */
    public function configureNumbers(array $data): void
    {
        $numeric = [];
        if ($this->type === CustomAttributeType::NUMBER) {
            $numeric = array_map(fn ($value) => (float) $value, array_filter(Arr::only($data, ['min', 'max', 'step']), fn ($value) => $value !== null));
        } else {
            $this->unit_of_measurement_id = null;
        }
        $this->replaceExtra(array_replace(Arr::except($this->getExtraArray(), ['min', 'max', 'step']), $numeric));
    }

    /** @return BelongsTo<UnitOfMeasurement, $this> */
    public function unitOfMeasurement(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class);
    }

    /** @return BelongsToMany<ItemType, $this, InventoryPivot> */
    public function applicableItemTypes(): BelongsToMany
    {
        return $this->belongsToMany(ItemType::class, 'item_type_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Category, $this, InventoryPivot> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Tag, $this, InventoryPivot> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    public function isGlobal(): bool
    {
        return empty($this->item_types) && ! ($this->getAttribute('categories_exists') ?? $this->categories()->exists())
            && ! ($this->getAttribute('tags_exists') ?? $this->tags()->exists())
            && ! ($this->getAttribute('applicable_item_types_exists') ?? $this->applicableItemTypes()->exists());
    }

    public function isVariantAxis(): bool
    {
        return DB::table('item_variant_group_axes')->where('organization_id', $this->organization_id)->where('custom_attribute_id', $this->id)->exists();
    }

    public function isInUse(): bool
    {
        if ($this->isVariantAxis()) {
            return true;
        }

        // Inventory values refer to the persisted code, even while an edit is dirty.
        $code = $this->getRawOriginal('code') ?? $this->code;

        return Item::query()->where('organization_id', $this->organization_id)
            ->whereRaw('jsonb_exists(extra::jsonb, ?)', [$code])->exists()
            || SerialNumber::query()->where('organization_id', $this->organization_id)
                ->whereRaw('jsonb_exists(extra::jsonb, ?)', [$code])->exists();
    }
}
