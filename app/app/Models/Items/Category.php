<?php

namespace App\Models\Items;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\LoadedRelationIdsResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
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
 * @property int|null $parent_id
 * @property-read Category|null $parent
 * @property-read Collection<int, Category> $children
 * @property string $icon
 * @property string|null $image
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read Collection<int, Brand> $brands
 * @property-read Collection<int, Item> $items
 * @property-read Collection<int, CustomAttribute> $customAttributes
 * @property-read Organization $organization
 */
#[DeleteConfirmation(titleKey: 'catalog.category.delete_title', descriptionKey: 'catalog.category.delete_confirm', noticeKeys: ['catalog.category.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('icon')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('parent_id')]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('brand_ids', source: 'brands', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[ResourceField('custom_attribute_ids', source: 'customAttributes', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[SearchableColumns(['name'])]
#[SearchableTranslations(['name'])]
#[FormField('name', new Components\Input, labelKey: 'catalog.fields.name', order: 10, group: 'general', required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('parent_id', new Components\Select, labelKey: 'catalog.fields.parent_id', order: 20, group: 'general', props: ['allowClear' => true, 'optionAvatarFallback' => 'folder'])]
#[FormField('brand_ids', new Components\MultiSelect, labelKey: 'catalog.fields.brand_ids', order: 30, group: 'general', props: ['optionAvatarFallback' => 'award'])]
#[FormField('custom_attribute_ids', new Components\MultiSelect, labelKey: 'catalog.fields.custom_attribute_ids', order: 40, group: 'general', props: ['optionAvatarFallback' => 'sliders-horizontal'])]
#[FormField('icon', new Components\IconPicker, labelKey: 'catalog.fields.icon', order: 50, group: 'appearance', required: true, props: ['fallback' => 'folder'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'catalog.fields.image', order: 60, group: 'appearance', descriptionKey: 'location.image_hint', props: ['cropAspectRatio' => 1])]
#[Table('categories')]
#[Fillable(['parent_id', 'name', 'icon', 'image', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural'])]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/categories.json', key: 'name', group: 'categories', icon: 'folder')]
class Category extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'icon' => 'folder'];

    public function inventoryMediaRouteParameter(): string
    {
        return 'record';
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsToMany<Brand, $this, InventoryPivot> */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_category')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_category_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<CustomAttribute, $this, InventoryPivot> */
    public function customAttributes(): BelongsToMany
    {
        return $this->belongsToMany(CustomAttribute::class, 'category_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    public function isInUse(): bool
    {
        return $this->children()->exists() || $this->items()->exists();
    }
}
