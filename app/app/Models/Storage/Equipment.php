<?php

namespace App\Models\Storage;

use App\Enums\Storage\StorageUnitOrderType;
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
use Skrynya\Laravel\Measurements\Thickness;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $code
 * @property string $type
 * @property int|null $equipment_type_id
 * @property StorageUnitOrderType $order_type
 * @property string $friendly_name
 * @property string $icon
 * @property Dimension|null $dimension
 * @property Thickness|null $thickness
 * @property string|null $image
 * @property string|null $image_header
 * @property array<string, mixed>|null $images
 * @property string $parent_type
 * @property int $parent_id
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_friendly_name
 * @property-read Collection<int, Item> $items
 * @property-read Model|null $parent
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Organization $organization
 * @property-read EquipmentType|null $equipmentType
 * @property-read Collection<int, EquipmentSection> $equipmentSections
 */
#[Table('equipments')]
#[Fillable(['code', 'type', 'equipment_type_id', 'order_type', 'friendly_name', 'icon', 'dimension', 'thickness', 'image', 'image_header', 'images', 'parent_type', 'parent_id', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name'])]
class Equipment extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'order_type' => StorageUnitOrderType::TOP_TO_BOTTOM->value, 'icon' => 'archive'];

    protected static function booted(): void
    {
        static::saving(fn (Equipment $model) => InventoryMorphs::validate($model, 'parent_type', 'parent_id', InventoryMorphs::EQUIPMENT_PARENTS, nullable: false));
    }

    /** @return MorphTo<Model, $this> */
    public function parent(): MorphTo
    {
        return InventoryMorphs::to($this, 'parent', 'parent_type', 'parent_id', InventoryMorphs::EQUIPMENT_PARENTS);
    }

    protected function casts(): array
    {
        return [
            'order_type' => StorageUnitOrderType::class,
            'dimension' => Dimension::class,
            'thickness' => Thickness::class,
            'images' => 'array',
        ];
    }

    /** @return BelongsTo<EquipmentType, $this> */
    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class, 'equipment_type_id');
    }

    /** @return HasMany<EquipmentSection, $this> */
    public function equipmentSections(): HasMany
    {
        return $this->hasMany(EquipmentSection::class, 'equipment_id')->orderBy('section');
    }

    /** @return BelongsToMany<Item, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_equipment')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return MorphMany<Container, $this> */
    public function containers(): MorphMany
    {
        return InventoryMorphs::many($this, Container::class, 'parent');
    }

    /** @return MorphMany<SerialNumber, $this> */
    public function serialNumbers(): MorphMany
    {
        return InventoryMorphs::many($this, SerialNumber::class, 'location');
    }
}
