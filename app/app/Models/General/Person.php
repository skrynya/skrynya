<?php

namespace App\Models\General;

use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property string $first_name
 * @property string $last_name
 * @property string|null $middle_name
 * @property string|null $image
 * @property-read string $full_name
 * @property-read Collection<int, Vehicle> $ownedVehicles
 * @property-read Collection<int, Container> $ownedContainers
 * @property-read Collection<int, SerialNumber> $ownedSerialNumbers
 * @property-read Collection<int, Item> $ownedItems
 * @property-read Collection<int, Item> $items
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[Table('persons')]
#[Fillable(['first_name', 'last_name', 'middle_name', 'image', 'translations', 'extra'])]
#[Appends(['full_name'])]
class Person extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    public function getFullNameAttribute(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name], fn ($value) => $value !== null && $value !== ''));
    }

    /** @return HasMany<Vehicle, $this> */
    public function ownedVehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'owner_person_id');
    }

    /** @return BelongsToMany<Container, $this> */
    public function ownedContainers(): BelongsToMany
    {
        return $this->belongsToMany(Container::class, 'container_person_ownerships')->withPivot(['id', 'organization_id', 'state_nonce']);
    }

    /** @return BelongsToMany<SerialNumber, $this> */
    public function ownedSerialNumbers(): BelongsToMany
    {
        return $this->belongsToMany(SerialNumber::class, 'serial_number_person_ownerships')->withPivot(['item_id', 'organization_id', 'state_nonce']);
    }

    /** @return BelongsToMany<Item, $this> */
    public function ownedItems(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_person_allocations')->withPivot(['organization_id', 'quantity_units']);
    }

    /** @return BelongsToMany<Item, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_person')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }
}
