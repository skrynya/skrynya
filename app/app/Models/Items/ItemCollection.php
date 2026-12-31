<?php

namespace App\Models\Items;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Pivots\InventoryPivot;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string|null $code
 * @property string|null $description
 * @property string $icon
 * @property string|null $color
 * @property string|null $image
 * @property string|null $image_header
 * @property bool $is_active
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read string|null $translated_description
 * @property-read Organization $organization
 * @property-read Collection<int, Item> $items
 */
#[DeleteConfirmation(titleKey: 'collection.delete_title', descriptionKey: 'collection.delete_confirm', noticeKeys: ['collection.delete_notice'])]
#[FormField('name', new Components\Input, labelKey: 'collection.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'collection.code', order: 20, props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'collection.description', order: 30, translatable: true, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 40)]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 50, group: 'appearance', props: ['fallback' => 'disc'])]
#[FormField('color', new Components\Color, labelKey: 'catalog.fields.color', order: 60, group: 'appearance')]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 70, group: 'appearance', descriptionKey: 'location.image_hint', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 80, group: 'appearance', descriptionKey: 'location.header_hint', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[Table('item_collections')]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('code')]
#[ResourceField('icon')]
#[ResourceField('color')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('is_active')]
#[ResourceField('items_count', whenPresent: true, omitNull: true, cast: ResourceCast::Integer)]
#[ResourceField('description', source: 'translated_description', detail: true)]
#[ResourceField('image_header', detail: true, resolver: InventoryMediaResolver::class)]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'code', 'description'])]
#[SearchableTranslations(['name', 'description'])]
#[Fillable(['name', 'code', 'description', 'icon', 'color', 'image', 'image_header', 'is_active', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural', 'translated_description'])]
class ItemCollection extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    public function inventoryMediaRouteParameter(): string
    {
        return 'collection';
    }

    protected $attributes = ['extra' => '{}', 'icon' => 'disc', 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_collection_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'position', 'extra', 'translations'])->withTimestamps()->orderByPivot('position')->orderByPivot('id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
