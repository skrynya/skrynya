<?php

namespace App\Models\Storage;

use App\Models\Concerns\HasDirectoryPhoto;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\General\Person;
use App\Models\Items\Brand;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property string $name
 * @property int|null $brand_id
 * @property int|null $room_id
 * @property int|null $owner_person_id
 * @property string|null $vin_number
 * @property string $icon
 * @property string|null $image
 * @property string|null $image_header
 * @property array<string, mixed>|null $images
 * @property string|null $parking_revision
 * @property array<string, mixed>|null $directory_service
 * @property-read string $translated_name
 * @property-read Brand|null $brand
 * @property-read Room|null $room
 * @property-read Person|null $ownerPerson
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, Item> $items
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[SearchableColumns(['name', 'vin_number'])]
#[SearchableTranslations(['name'])]
#[FormField('name', new Components\Input, labelKey: 'vehicle.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('brand_id', new Components\Select, labelKey: 'vehicle.brand', order: 20, props: ['searchable' => true, 'allowClear' => true, 'optionAvatarFallback' => 'award'])]
#[FormField('vin_number', new Components\Input, labelKey: 'vehicle.vin', order: 30, props: ['maxlength' => 255])]
#[FormField('registration_plate', new Components\Input, labelKey: 'vehicle.plate', order: 40, props: ['maxlength' => 64])]
#[FormField('odometer_km', new Components\Number, labelKey: 'vehicle.odometer', order: 50, props: ['min' => 0, 'max' => 999999999, 'step' => 1])]
#[FormField('owner_person_id', new Components\Select, labelKey: 'vehicle.owner', order: 60, props: ['searchable' => true, 'allowClear' => true, 'optionAvatarFallback' => 'user-round'])]
#[FormField('room_id', new Components\Select, labelKey: 'vehicle.parking', order: 70, props: ['searchable' => true, 'allowClear' => true, 'optionAvatarFallback' => 'door-open'])]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 80, required: true, group: 'appearance', props: ['fallback' => 'car'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 90, group: 'appearance', descriptionKey: 'location.image_hint', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 100, group: 'appearance', descriptionKey: 'location.header_hint', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[Table('vehicles')]
#[Fillable(['name', 'brand_id', 'room_id', 'owner_person_id', 'vin_number', 'icon', 'image', 'image_header', 'images', 'translations', 'extra'])]
#[Appends(['translated_name'])]
#[ExtraField('directory_service', cast: 'array')]
class Vehicle extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasDirectoryPhoto, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    protected function casts(): array
    {
        return ['images' => 'array'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Person, $this> */
    public function ownerPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'owner_person_id');
    }

    /** @return MorphMany<Container, $this> */
    public function containers(): MorphMany
    {
        return InventoryMorphs::many($this, Container::class, 'parent');
    }

    /** @return MorphMany<SerialNumber, $this> */
    public function serialNumbers(): MorphMany
    {
        return InventoryMorphs::many($this, SerialNumber::class, 'location');
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_vehicle')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }
}
