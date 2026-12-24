<?php

namespace App\Models\Location;

use App\Enums\Location\LocationType;
use App\Models\Floor\Floor;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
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
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[Table('locations')]
#[Fillable(['name', 'code', 'type', 'icon', 'image', 'image_header', 'location', 'description', 'is_active', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
class Location extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'is_active' => true];

    protected function casts(): array
    {
        return ['type' => LocationType::class, 'is_active' => 'boolean'];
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
}
