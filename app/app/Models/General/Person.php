<?php

namespace App\Models\General;

use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Concerns\HasDirectoryPhoto;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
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
 * @property string $first_name
 * @property string $last_name
 * @property string|null $middle_name
 * @property string|null $image
 * @property-read string $display_name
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
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('name', source: 'display_name')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('first_name', detail: true)]
#[ResourceField('middle_name', detail: true)]
#[ResourceField('last_name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(self::NAME_FIELDS)]
#[SearchableTranslations(self::NAME_FIELDS)]
#[FormField('first_name', new Components\Input, labelKey: 'person.first_name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('middle_name', new Components\Input, labelKey: 'person.middle_name', order: 20, translatable: true, props: ['maxlength' => 255])]
#[FormField('last_name', new Components\Input, labelKey: 'person.last_name', order: 30, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 40, group: 'appearance', descriptionKey: 'location.image_hint', props: ['cropAspectRatio' => 1])]
#[Fillable(['first_name', 'last_name', 'middle_name', 'image', 'translations', 'extra'])]
#[Appends(['full_name'])]
class Person extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasDirectoryPhoto, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    public const DEFAULT_ICON = 'user-round';

    public const NAME_FIELDS = ['first_name', 'middle_name', 'last_name'];

    public const WRITE_FIELDS = [...self::NAME_FIELDS, 'image', 'translations'];

    protected $attributes = ['extra' => '{}'];

    public function getFullNameAttribute(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name], fn ($value) => $value !== null && $value !== ''));
    }

    public function getDisplayNameAttribute(): string
    {
        return implode(' ', array_filter(array_map(fn ($field) => $this->getTranslation($field), self::NAME_FIELDS), fn ($value) => is_string($value) && $value !== ''));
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

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_person')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }
}
