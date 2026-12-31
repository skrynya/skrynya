<?php

namespace App\Models\Floor;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Services\Floors\FloorLocationOptions;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property int $location_id
 * @property int $floor_number
 * @property string|null $display_label
 * @property array<string, mixed>|null $translations
 * @property string|null $image
 * @property string|null $image_header
 * @property-read string $name
 * @property-read Location $location
 * @property-read Collection<int, Room> $rooms
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, Equipment> $equipments
 * @property-read Collection<int, SerialNumber> $serialNumbers
 */
#[DeleteConfirmation(titleKey: 'floor.delete_title', descriptionKey: 'floor.delete_confirm', noticeKeys: ['floor.delete_notice'])]
#[FormField('location_id', new Components\Select, labelKey: 'floor.location', order: 5, required: true, optionsProvider: FloorLocationOptions::class, props: ['optionAvatarFallback' => 'map-pin'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 30, descriptionKey: 'location.image_hint', group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 40, descriptionKey: 'location.header_hint', group: 'appearance', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[FormField('floor_number', new Components\Number, labelKey: 'location.floor_number', order: 10, required: true, props: ['min' => -100, 'max' => 1000, 'step' => 1])]
#[FormField('display_label', new Components\Input, labelKey: 'location.floor_label', order: 20, translatable: true, props: ['maxlength' => 100])]
#[SearchableColumns(['display_label'])]
#[SearchableTranslations(['display_label'])]
#[Table('floors')]
#[Fillable(['location_id', 'floor_number', 'display_label', 'image', 'image_header', 'translations'])]
#[Appends(['name'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('location_id')]
#[ResourceField('floor_number')]
#[ResourceField('display_label')]
#[ResourceField('name')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('image_header', resolver: InventoryMediaResolver::class)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('created_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[ResourceField('updated_at', detail: true, cast: ResourceCast::IsoDateTime)]
class Floor extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected function casts(): array
    {
        return ['floor_number' => 'integer'];
    }

    public function getNameAttribute(): string
    {
        $label = $this->getTranslation('display_label');

        return is_string($label) && $label !== '' ? $label : __('floor.floor_number', ['number' => $this->floor_number]);
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('room_number');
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

    public function isInUse(): bool
    {
        return $this->rooms()->exists()
            || $this->containers()->exists()
            || $this->equipments()->exists()
            || $this->serialNumbers()->exists();
    }
}
