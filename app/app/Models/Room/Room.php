<?php

namespace App\Models\Room;

use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Http\Resources\Api\V1\Fields\DimensionResolver;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Vehicle;
use App\Services\Measurements\DimensionFields;
use App\Services\Rooms\RoomFloorOptions;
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
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property int $floor_id
 * @property int|null $room_number
 * @property string $url
 * @property string $icon
 * @property string|null $image
 * @property string|null $image_header
 * @property string $friendly_name
 * @property Dimension|null $dimension
 * @property string|null $description
 * @property bool $is_active
 * @property bool $is_default
 * @property-read string $translated_name
 * @property-read string $translated_friendly_name
 * @property-read string|null $translated_description
 * @property-read Floor $floor
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, Equipment> $equipments
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Collection<int, Item> $items
 * @property-read Collection<int, Vehicle> $vehicles
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[DeleteConfirmation(titleKey: 'room.delete_title', descriptionKey: 'room.delete_confirm', noticeKeys: ['room.delete_notice'])]
#[FormField('floor_id', new Components\Select, labelKey: 'room.floor', order: 5, required: true, optionsProvider: RoomFloorOptions::class, props: ['optionAvatarFallback' => 'layers'])]
#[FormField('friendly_name', new Components\Input, labelKey: 'room.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('room_number', new Components\Number, labelKey: 'room.number', order: 20, props: ['min' => 0, 'max' => 1000000, 'step' => 1])]
#[FormField('url', new Components\Input, labelKey: 'room.identifier', order: 30, descriptionKey: 'room.identifier_hint', props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'location.fields.description', order: 40, translatable: true, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 50)]
#[FormField('is_default', new Components\SwitchInput, labelKey: 'room.default', order: 60)]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 70, group: 'dimensions', optionsProvider: DimensionUnitOptions::class, props: [...DimensionFields::EDITOR_PROPS, 'defaultUnit' => DimensionUnit::M->value])]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 110, required: true, group: 'appearance', props: ['fallback' => self::DEFAULT_ICON])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 120, descriptionKey: 'location.image_hint', group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 130, descriptionKey: 'location.header_hint', group: 'appearance', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[Table('rooms')]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('floor_id')]
#[ResourceField('room_number')]
#[ResourceField('friendly_name')]
#[ResourceField('name', source: 'translated_friendly_name')]
#[ResourceField('icon')]
#[ResourceField('is_active')]
#[ResourceField('is_default')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('image_header', resolver: InventoryMediaResolver::class)]
#[ResourceField('url', detail: true)]
#[ResourceField('description', detail: true)]
#[ResourceField('translated_description', detail: true)]
#[ResourceField('dimension', detail: true, resolver: DimensionResolver::class)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('created_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[ResourceField('updated_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[SearchableColumns(['friendly_name', 'description', 'url'])]
#[SearchableTranslations(['friendly_name', 'name', 'description'])]
#[Fillable(['floor_id', 'room_number', 'url', 'icon', 'image', 'image_header', 'friendly_name', 'dimension', 'description', 'is_active', 'is_default', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name', 'translated_description'])]
class Room extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    public const DEFAULT_ICON = 'fluent:conference-room-28-filled';

    protected $attributes = ['extra' => '{}', 'is_active' => true, 'is_default' => false];

    protected function casts(): array
    {
        return ['room_number' => 'integer', 'dimension' => Dimension::class, 'is_active' => 'boolean', 'is_default' => 'boolean'];
    }

    /** @return BelongsTo<Floor, $this> */
    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    /** @return HasMany<Vehicle, $this> */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /** @return MorphMany<Container, $this> */
    public function containers(): MorphMany
    {
        return InventoryMorphs::many($this, Container::class, 'parent');
    }

    /** @return MorphMany<Equipment, $this> */
    public function equipments(): MorphMany
    {
        return InventoryMorphs::many($this, Equipment::class, 'parent');
    }

    /** @return MorphMany<SerialNumber, $this> */
    public function serialNumbers(): MorphMany
    {
        return InventoryMorphs::many($this, SerialNumber::class, 'location');
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_room')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
    }

    public function isInUse(): bool
    {
        return $this->containers()->exists()
            || $this->equipments()->exists()
            || $this->serialNumbers()->exists()
            || $this->items()->exists()
            || $this->vehicles()->exists();
    }
}
