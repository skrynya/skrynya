<?php

namespace App\Models\Items;

use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Http\Resources\Api\V1\Fields\DimensionResolver;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\ItemQuantityResolver;
use App\Http\Resources\Api\V1\Fields\LoadedRelationIdsResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\General\Person;
use App\Models\General\UnitOfMeasurement;
use App\Models\Pivots\InventoryPivot;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use App\Models\Values\ExtraDimension;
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
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\Gtin\Gtin;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property int|null $item_type_id
 * @property int|null $variant_group_id
 * @property string|null $variant_signature
 * @property string|null $bundle_mode
 * @property numeric-string|null $effective_quantity
 * @property-read ItemVariantGroup|null $variantGroup
 * @property-read Collection<int, ItemBundleComponent> $bundleComponents
 * @property-read Collection<int, ItemBundleComponent> $usedInBundles
 * @property string $name
 * @property string|null $description
 * @property string|null $icon
 * @property Gtin|null $ean
 * @property string|null $image
 * @property string|null $image_header
 * @property array<int|string, mixed>|null $images
 * @property int|null $unit_of_measurement_id
 * @property numeric-string $total_quantity
 * @property int|null $brand_id
 * @property int|null $country_id
 * @property ExtraDimension|null $dimension
 * @property string|null $expires_at
 * @property string|null $batch_number
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read string|null $translated_description
 * @property-read Collection<int, Room> $rooms
 * @property-read Collection<int, Vehicle> $vehicles
 * @property-read Collection<int, Person> $persons
 * @property-read Organization $organization
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, ItemCollection> $collections
 * @property-read Brand|null $brand
 * @property-read Country|null $country
 * @property-read UnitOfMeasurement|null $unitOfMeasurement
 * @property-read ItemType|null $itemType
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Container> $storageContainers
 * @property-read Collection<int, Equipment> $storageEquipments
 * @property-read Collection<int, Shelf> $storageShelfs
 */
#[DeleteConfirmation(titleKey: 'item.delete_title', descriptionKey: 'item.delete_confirm', noticeKeys: ['item.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('icon')]
#[ResourceField('ean', cast: ResourceCast::String)]
#[ResourceField('total_quantity', resolver: ItemQuantityResolver::class)]
#[ResourceField('bundle_mode')]
#[ResourceField('variant_group_id')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('image_header', resolver: InventoryMediaResolver::class)]
#[ResourceField('brand_id')]
#[ResourceField('item_type_id')]
#[ResourceField('country_id')]
#[ResourceField('unit_of_measurement_id')]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('description', detail: true)]
#[ResourceField('translated_description', detail: true)]
#[ResourceField('dimension', detail: true, resolver: DimensionResolver::class)]
#[ResourceField('expires_at', detail: true)]
#[ResourceField('batch_number', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('category_ids', source: 'categories', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[ResourceField('tag_ids', source: 'tags', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[SearchableColumns(['name', 'description', 'ean'])]
#[SearchableTranslations(['name', 'description'])]
#[FormField('name', new Components\Input, labelKey: 'item.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('item_type_id', new Components\Select, labelKey: 'item.type', order: 20, props: ['optionAvatarFallback' => 'layers', 'allowClear' => true, 'hideDisabledOptions' => true])]
#[FormField('bundle_mode', new Components\Select, labelKey: 'item.bundle_mode', order: 25)]
#[FormField('unit_of_measurement_id', new Components\Select, labelKey: 'item.unit', order: 30, props: ['optionAvatarFallback' => 'ruler', 'allowClear' => true])]
#[FormField('total_quantity', new Components\Number, labelKey: 'item.quantity', order: 40, required: true, props: ['min' => 0, 'max' => 99999999.9999, 'step' => 0.0001])]
#[FormField('serial_number', new Components\Input, labelKey: 'item.serial_number', order: 45, props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'location.fields.description', order: 50, translatable: true, props: ['maxlength' => 2000])]
#[FormField('ean', new Components\Input, labelKey: 'item.ean', order: 60, group: 'identifiers', props: ['maxlength' => 14, 'inputmode' => 'numeric'])]
#[FormField('batch_number', new Components\Input, labelKey: 'item.batch_number', order: 70, group: 'identifiers', props: ['maxlength' => 255])]
#[FormField('expires_at', new Components\Input, labelKey: 'item.expires_at', order: 80, group: 'identifiers', props: ['type' => 'date'])]
#[FormField('variant_group_id', new Components\Select, labelKey: 'item.variant_group', order: 85, group: 'taxonomy', props: ['optionAvatarFallback' => 'layers', 'searchable' => true, 'allowClear' => true, 'hideWhenEmpty' => true])]
#[FormField('brand_id', new Components\Select, labelKey: 'item.brand', order: 110, group: 'taxonomy', props: ['optionAvatarFallback' => 'bookmark', 'allowClear' => true, 'searchable' => true])]
#[FormField('country_id', new Components\Select, labelKey: 'item.country', order: 120, group: 'taxonomy', props: ['optionAvatarFallback' => 'globe', 'allowClear' => true, 'searchable' => true])]
#[FormField('category_ids', new Components\MultiSelect, labelKey: 'item.categories', order: 90, group: 'taxonomy', props: ['optionAvatarFallback' => 'folder'])]
#[FormField('tag_ids', new Components\MultiSelect, labelKey: 'item.tags', order: 100, group: 'taxonomy', props: ['optionAvatarFallback' => 'tag', 'hideWhenEmpty' => true])]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 130, group: 'dimensions', optionsProvider: DimensionUnitOptions::class, props: DimensionFields::EDITOR_PROPS)]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 140, group: 'appearance', required: true, props: ['fallback' => 'package'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 150, group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 160, group: 'appearance', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[Table('items')]
#[Fillable(['item_type_id', 'bundle_mode', 'name', 'description', 'icon', 'ean', 'image', 'image_header', 'images', 'unit_of_measurement_id', 'total_quantity', 'brand_id', 'country_id', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural', 'translated_description'])]
#[ExtraField('dimension', cast: ExtraDimension::class)]
#[ExtraField('expires_at', cast: 'string')]
#[ExtraField('batch_number', cast: 'string')]
class Item extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'total_quantity' => '0.0000', 'icon' => 'package'];

    protected function casts(): array
    {
        return ['ean' => Gtin::class, 'images' => 'array', 'total_quantity' => 'decimal:4', 'effective_quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<ItemType, $this> */
    public function itemType(): BelongsTo
    {
        return $this->belongsTo(ItemType::class);
    }

    /** @return BelongsTo<ItemVariantGroup, $this> */
    public function variantGroup(): BelongsTo
    {
        return $this->belongsTo(ItemVariantGroup::class, 'variant_group_id');
    }

    /** @return HasMany<ItemBundleComponent, $this> */
    public function bundleComponents(): HasMany
    {
        return $this->hasMany(ItemBundleComponent::class, 'bundle_item_id');
    }

    /** @return HasMany<ItemBundleComponent, $this> */
    public function usedInBundles(): HasMany
    {
        return $this->hasMany(ItemBundleComponent::class, 'component_item_id');
    }

    /** @return HasMany<ItemBundleInstance, $this> */
    public function bundleInstances(): HasMany
    {
        return $this->hasMany(ItemBundleInstance::class, 'bundle_item_id');
    }

    public function displayedQuantity(): string
    {
        return $this->effective_quantity ?? $this->total_quantity;
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<UnitOfMeasurement, $this> */
    public function unitOfMeasurement(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class);
    }

    /** @return HasMany<SerialNumber, $this> */
    public function serialNumbers(): HasMany
    {
        return $this->hasMany(SerialNumber::class);
    }

    /** @return HasMany<SerialNumber, $this> */
    public function availableSerialNumbers(): HasMany
    {
        return $this->serialNumbers()->available();
    }

    /** @return BelongsToMany<Category, $this, InventoryPivot> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'item_category_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Container, $this, InventoryPivot> */
    public function storageContainers(): BelongsToMany
    {
        return $this->belongsToMany(Container::class, 'item_container')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Equipment, $this, InventoryPivot> */
    public function storageEquipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'item_equipment')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Shelf, $this, InventoryPivot> */
    public function storageShelfs(): BelongsToMany
    {
        return $this->belongsToMany(Shelf::class, 'item_shelf')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Room, $this, InventoryPivot> */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'item_room')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Vehicle, $this, InventoryPivot> */
    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'item_vehicle')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Person, $this, InventoryPivot> */
    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'item_person')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Tag, $this, InventoryPivot> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'item_tag_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<ItemCollection, $this, InventoryPivot> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ItemCollection::class, 'item_collection_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'position', 'extra', 'translations'])->withTimestamps();
    }
}
