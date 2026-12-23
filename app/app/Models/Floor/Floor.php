<?php

namespace App\Models\Floor;

use App\Models\Location\Location;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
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
 * @property string|null $image
 * @property string|null $image_header
 * @property-read string $name
 * @property-read Location $location
 * @property-read Collection<int, Room> $rooms
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, Equipment> $equipments
 */
#[Table('floors')]
#[Fillable(['location_id', 'floor_number', 'display_label', 'image', 'image_header'])]
#[Appends(['name'])]
class Floor extends Model
{
    use BelongsToOrganization, HasShortflakeId, HasUserStamps;

    protected function casts(): array
    {
        return ['floor_number' => 'integer'];
    }

    public function getNameAttribute(): string
    {
        return $this->display_label ?: __('floor.floor_number', ['number' => $this->floor_number]);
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
}
