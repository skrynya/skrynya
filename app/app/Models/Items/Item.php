<?php

namespace App\Models\Items;

use App\Models\General\Person;
use App\Models\General\UnitOfMeasurement;
use App\Models\Pivots\InventoryPivot;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use App\Models\Values\ExtraDimension;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
 * @property string $name
 * @property string|null $description
 * @property string|null $icon
 * @property Gtin|null $ean
 * @property string|null $image
 * @property string|null $image_header
 * @property array<string, mixed>|null $images
 * @property int|null $unit_of_measurement_id
 * @property string $total_quantity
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
#[Table('items')]
#[Fillable(['item_type_id', 'name', 'description', 'icon', 'ean', 'image', 'image_header', 'images', 'unit_of_measurement_id', 'brand_id', 'country_id', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural', 'translated_description'])]
#[ExtraField('dimension', cast: ExtraDimension::class)]
#[ExtraField('expires_at', cast: 'string')]
#[ExtraField('batch_number', cast: 'string')]
class Item extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'total_quantity' => '0.0000'];

    protected function casts(): array
    {
        return ['ean' => Gtin::class, 'images' => 'array', 'total_quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<ItemType, $this> */
    public function itemType(): BelongsTo
    {
        return $this->belongsTo(ItemType::class);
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

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'item_category_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Container, $this> */
    public function storageContainers(): BelongsToMany
    {
        return $this->belongsToMany(Container::class, 'item_container')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Equipment, $this> */
    public function storageEquipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'item_equipment')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Shelf, $this> */
    public function storageShelfs(): BelongsToMany
    {
        return $this->belongsToMany(Shelf::class, 'item_shelf')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Room, $this> */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'item_room')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Vehicle, $this> */
    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'item_vehicle')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Person, $this> */
    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'item_person')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'item_tag_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<ItemCollection, $this> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ItemCollection::class, 'item_collection_pivot')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'position', 'extra', 'translations'])->withTimestamps();
    }
}
