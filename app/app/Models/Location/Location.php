<?php

namespace App\Models\Location;

use App\Enums\Location\LocationType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Floor\Floor;
use App\Models\Items\SerialNumber;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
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
 * @property string $code
 * @property LocationType $type
 * @property string $icon
 * @property string|null $image
 * @property string|null $image_header
 * @property string|null $location
 * @property string|null $description
 * @property bool $is_active
 * @property-read string $translated_name
 * @property-read string|null $translated_description
 * @property-read Collection<int, Floor> $floors
 * @property-read Collection<int, Room> $rooms
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, Equipment> $equipments
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[DeleteConfirmation(titleKey: 'location.delete_title', descriptionKey: 'location.delete_confirm', noticeKeys: ['location.delete_notice'])]
#[FormField('name', new Components\Input, labelKey: 'location.fields.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'location.fields.code', order: 20, required: true, props: ['maxlength' => 50])]
#[FormField('type', new Components\Select, labelKey: 'location.fields.type', order: 30, required: true, options: [['value' => 'internal', 'labelKey' => 'location.internal'], ['value' => 'external', 'labelKey' => 'location.external']])]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 40, required: true, group: 'appearance', props: ['fallback' => 'map-pin'])]
#[FormField('location', new Components\Input, labelKey: 'location.fields.location', order: 50, props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'location.fields.description', order: 60, translatable: true, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 70)]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 80, descriptionKey: 'location.image_hint', group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 90, descriptionKey: 'location.header_hint', group: 'appearance', props: ['maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true, 'cropAspectRatio' => 2560 / 440])]
#[Table('locations')]
#[Fillable(['name', 'code', 'type', 'icon', 'image', 'image_header', 'location', 'description', 'is_active', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('name')]
#[ResourceField('translated_name')]
#[ResourceField('code')]
#[ResourceField('type', cast: ResourceCast::EnumValue)]
#[ResourceField('icon')]
#[ResourceField('location')]
#[ResourceField('is_active')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('image_header', resolver: InventoryMediaResolver::class)]
#[ResourceField('description', detail: true)]
#[ResourceField('translated_description', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('created_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[ResourceField('updated_at', detail: true, cast: ResourceCast::IsoDateTime)]
#[SearchableColumns(['name', 'code', 'location', 'description'])]
#[SearchableTranslations(['name', 'description'])]
class Location extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'is_active' => true];

    protected function casts(): array
    {
        return ['type' => LocationType::class, 'is_active' => 'boolean'];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function active(Builder $query, bool $active = true): Builder
    {
        return $query->where('is_active', $active);
    }

    /** @return HasMany<Floor, $this> */
    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class)->orderBy('floor_number');
    }

    /** @return HasManyThrough<Room, Floor, $this> */
    public function rooms(): HasManyThrough
    {
        return $this->hasManyThrough(Room::class, Floor::class);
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
        return $this->floors()->exists()
            || $this->containers()->exists()
            || $this->equipments()->exists()
            || $this->serialNumbers()->exists();
    }
}
