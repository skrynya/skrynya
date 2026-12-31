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
 * @property string $color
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
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Item> $items
 * @property-read Organization $organization
 */
#[DeleteConfirmation(titleKey: 'catalog.brand.delete_title', descriptionKey: 'catalog.brand.delete_confirm', noticeKeys: ['catalog.brand.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('icon')]
#[ResourceField('color')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('category_ids', source: 'categories', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[SearchableColumns(['name'])]
#[SearchableTranslations(['name'])]
#[FormField('name', new Components\Input, labelKey: 'catalog.fields.name', order: 10, group: 'general', required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('category_ids', new Components\MultiSelect, labelKey: 'catalog.fields.category_ids', order: 20, group: 'general', props: ['optionAvatarFallback' => 'folder'])]
#[FormField('color', new Components\Color, labelKey: 'catalog.fields.color', order: 30, group: 'appearance', required: true)]
#[FormField('icon', new Components\IconPicker, labelKey: 'catalog.fields.icon', order: 40, group: 'appearance', required: true, props: ['fallback' => 'award'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'catalog.fields.image', order: 50, group: 'appearance', descriptionKey: 'location.image_hint', props: ['cropAspectRatio' => 1])]
#[Table('brands')]
#[Fillable(['name', 'color', 'icon', 'image', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural'])]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/brands.json', key: 'name', group: 'brands', icon: 'award')]
class Brand extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'color' => '#666666', 'icon' => 'award'];

    public function inventoryMediaRouteParameter(): string
    {
        return 'record';
    }

    /** @return BelongsToMany<Category, $this, InventoryPivot> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'brand_category')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function isInUse(): bool
    {
        return $this->items()->exists();
    }
}
