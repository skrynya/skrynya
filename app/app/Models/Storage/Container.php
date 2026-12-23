<?php

namespace App\Models\Storage;

use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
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
 * @property string|null $parent_type
 * @property int|null $parent_id
 * @property int|null $parent_container_id
 * @property string $code
 * @property string $container_type
 * @property int|null $container_type_id
 * @property string $friendly_name
 * @property int $order_number
 * @property bool $is_active
 * @property Dimension|null $dimension
 * @property string|null $image
 * @property string|null $image_header
 * @property array<string, mixed>|null $images
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_friendly_name
 * @property-read string|null $translated_description
 * @property-read Collection<int, Item> $items
 * @property-read Model|null $parent
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Organization $organization
 * @property-read ContainerType|null $containerType
 * @property-read Container|null $parentContainer
 * @property-read Collection<int, Container> $children
 */
#[Table('containers')]
#[Fillable(['parent_type', 'parent_id', 'parent_container_id', 'code', 'container_type', 'container_type_id', 'friendly_name', 'order_number', 'is_active', 'dimension', 'image', 'image_header', 'images', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name', 'translated_description'])]
class Container extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'container_type' => 'box', 'order_number' => 0, 'is_active' => true];

    protected static function booted(): void
    {
        static::saving(fn (Container $model) => InventoryMorphs::validate($model, 'parent_type', 'parent_id', InventoryMorphs::CONTAINER_PARENTS, nullable: true));
    }

    /** @return MorphTo<Model, $this> */
    public function parent(): MorphTo
    {
        return InventoryMorphs::to($this, 'parent', 'parent_type', 'parent_id', InventoryMorphs::CONTAINER_PARENTS);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order_number' => 'integer',
            'dimension' => Dimension::class,
            'images' => 'array',
        ];
    }

    /** @return BelongsTo<ContainerType, $this> */
    public function containerType(): BelongsTo
    {
        return $this->belongsTo(ContainerType::class, 'container_type_id');
    }

    /** @return BelongsTo<Container, $this> */
    public function parentContainer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_container_id');
    }

    /** @return HasMany<Container, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_container_id');
    }

    /** @return BelongsToMany<Item, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_container')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return MorphMany<SerialNumber, $this> */
    public function serialNumbers(): MorphMany
    {
        return InventoryMorphs::many($this, SerialNumber::class, 'location');
    }
}
