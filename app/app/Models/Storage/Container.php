<?php

namespace App\Models\Storage;

use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Http\Resources\Api\V1\Fields\ContainerParentResolver;
use App\Http\Resources\Api\V1\Fields\DimensionResolver;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Models\Relations\OrganizationMorphTo;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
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
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string|null $parent_type
 * @property int|null $parent_id
 * @property int|null $parent_container_id
 * @property string $code
 * @property string $container_type
 * @property int|null $container_type_id
 * @property string $friendly_name
 * @property int $order_number
 * @property bool $is_active
 * @property Dimension|null $dimension
 * @property string|null $image
 * @property string|null $image_header
 * @property array<string, mixed>|null $images
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_friendly_name
 * @property-read string|null $translated_description
 * @property-read Collection<int, Item> $items
 * @property-read Model|null $parent
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Organization $organization
 * @property-read ContainerType|null $containerType
 * @property-read Container|null $parentContainer
 * @property-read Collection<int, Container> $children
 */
#[DeleteConfirmation(titleKey: 'container.delete_title', descriptionKey: 'container.delete_confirm', noticeKeys: ['container.delete_notice'])]
#[FormField('friendly_name', new Components\Input, labelKey: 'container.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'container.code', order: 20, descriptionKey: 'container.code_hint', props: ['maxlength' => 255])]
#[FormField('container_type_id', new Components\Select, labelKey: 'container.type', order: 30, props: ['optionAvatarFallback' => 'box', 'searchable' => true, 'allowClear' => true])]
#[FormField('parent', new Components\Select, labelKey: 'container.parent', order: 40, props: ['optionAvatarFallback' => 'map-pin', 'searchable' => true, 'allowClear' => true])]
#[FormField('order_number', new Components\Number, labelKey: 'container.order', order: 50, props: ['min' => 0, 'max' => 1000000, 'step' => 1])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 60)]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 70, group: 'dimensions', optionsProvider: DimensionUnitOptions::class, props: [...DimensionFields::EDITOR_PROPS, 'defaultUnit' => DimensionUnit::CM->value])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 80, group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 90, group: 'appearance', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[SearchableColumns(['friendly_name', 'code'])]
#[SearchableTranslations(['friendly_name', 'name'])]
#[Table('containers')]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name', source: 'translated_friendly_name')]
#[ResourceField('friendly_name')]
#[ResourceField('code')]
#[ResourceField('is_active')]
#[ResourceField('order_number')]
#[ResourceField('container_type_id')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('image_header', resolver: InventoryMediaResolver::class)]
#[ResourceField('parent', detail: true, resolver: ContainerParentResolver::class)]
#[ResourceField('dimension', detail: true, resolver: DimensionResolver::class)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('created_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[ResourceField('updated_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[Fillable(['parent_type', 'parent_id', 'parent_container_id', 'code', 'container_type', 'container_type_id', 'friendly_name', 'order_number', 'is_active', 'dimension', 'image', 'image_header', 'images', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name', 'translated_description'])]
class Container extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'container_type' => 'box', 'order_number' => 0, 'is_active' => true];

    protected static function booted(): void
    {
        static::saving(fn (Container $model) => InventoryMorphs::validate($model, 'parent_type', 'parent_id', InventoryMorphs::CONTAINER_PARENTS, nullable: true));
    }

    public function parent(): OrganizationMorphTo
    {
        return InventoryMorphs::to($this, 'parent', 'parent_type', 'parent_id', InventoryMorphs::CONTAINER_PARENTS);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order_number' => 'integer',
            'dimension' => Dimension::class,
            'images' => 'array',
        ];
    }

    /** @return BelongsTo<ContainerType, $this> */
    public function containerType(): BelongsTo
    {
        return $this->belongsTo(ContainerType::class, 'container_type_id');
    }

    /** @return BelongsTo<Container, $this> */
    public function parentContainer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_container_id');
    }

    /** @return HasMany<Container, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_container_id');
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_container')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    public function isInUse(): bool
    {
        return $this->children()->exists() || $this->items()->exists() || $this->serialNumbers()->exists()
            || DB::table('container_person_ownerships')->where('container_id', $this->id)->exists()
            || DB::table('layout_positions')->where('container_id', $this->id)->exists();
    }

    /** @return MorphMany<SerialNumber, $this> */
    public function serialNumbers(): MorphMany
    {
        return InventoryMorphs::many($this, SerialNumber::class, 'location');
    }
}
