<?php

namespace App\Models\Room;

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Measurements\Dimension;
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
#[Table('rooms')]
#[Fillable(['floor_id', 'room_number', 'url', 'icon', 'image', 'image_header', 'friendly_name', 'dimension', 'description', 'is_active', 'is_default', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name', 'translated_description'])]
class Room extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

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

    /** @return BelongsToMany<Item, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_room')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }
}
