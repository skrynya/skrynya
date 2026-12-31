<?php

namespace App\Models\Items;

use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $bundle_item_id
 * @property-read Item $bundle
 * @property-read Collection<int, SerialNumber> $serialNumbers
 */
#[Fillable(['bundle_item_id'])]
class ItemBundleInstance extends Model
{
    use BelongsToOrganization, HasShortflakeId;

    public const PLACEMENT_RELATIONS = ['rooms', 'containers', 'equipments', 'shelves'];

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function unplaced(Builder $query): Builder
    {
        foreach (self::PLACEMENT_RELATIONS as $relation) {
            $query->doesntHave($relation);
        }

        return $query;
    }

    public function isPlaced(): bool
    {
        return static::query()->whereKey($this->id)->where('organization_id', $this->organization_id)->unplaced()->doesntExist();
    }

    /** @return BelongsTo<Item, $this> */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'bundle_item_id');
    }

    /** @return BelongsToMany<Room, $this> */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'item_room', 'bundle_instance_id', 'room_id');
    }

    /** @return BelongsToMany<Container, $this> */
    public function containers(): BelongsToMany
    {
        return $this->belongsToMany(Container::class, 'item_container', 'bundle_instance_id', 'container_id');
    }

    /** @return BelongsToMany<Equipment, $this> */
    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'item_equipment', 'bundle_instance_id', 'equipment_id');
    }

    /** @return BelongsToMany<Shelf, $this> */
    public function shelves(): BelongsToMany
    {
        return $this->belongsToMany(Shelf::class, 'item_shelf', 'bundle_instance_id', 'shelf_id');
    }

    /** @return HasMany<SerialNumber, $this> */
    public function serialNumbers(): HasMany
    {
        return $this->hasMany(SerialNumber::class, 'bundle_instance_id');
    }
}
