<?php

namespace App\Models\Storage;

use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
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
 * @property int $equipment_section_id
 * @property int $order_position
 * @property Dimension|null $dimension
 * @property Thickness|null $thickness
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_section
 * @property-read Collection<int, Container> $containers
 * @property-read Collection<int, SerialNumber> $serialNumbers
 * @property-read Organization $organization
 * @property-read EquipmentSection|null $equipmentSection
 * @property-read Collection<int, Item> $items
 */
#[FormField('order_position', new Components\Number, labelKey: 'equipment.position', order: 10, required: true, props: ['min' => 1, 'max' => 10000, 'step' => 1])]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 30, optionsProvider: DimensionUnitOptions::class, props: DimensionFields::EDITOR_PROPS)]
#[FormField('thickness_mm', new Components\Number, labelKey: 'equipment.thickness_mm', order: 40, props: ['min' => 0.1, 'max' => 1000, 'step' => 0.1])]
#[FormField('wall_left', new Components\SwitchInput, labelKey: 'equipment.wall_left', order: 50, group: 'appearance')]
#[FormField('wall_left_color', new Components\Color, labelKey: 'equipment.wall_left_color', order: 60, group: 'appearance')]
#[FormField('wall_right', new Components\SwitchInput, labelKey: 'equipment.wall_right', order: 70, group: 'appearance')]
#[FormField('wall_right_color', new Components\Color, labelKey: 'equipment.wall_right_color', order: 80, group: 'appearance')]
#[FormField('wall_top', new Components\SwitchInput, labelKey: 'equipment.wall_top', order: 90, group: 'appearance')]
#[FormField('wall_top_color', new Components\Color, labelKey: 'equipment.wall_top_color', order: 100, group: 'appearance')]
#[SearchableTranslations(['name'])]
#[Table('shelfs')]
#[Fillable(['equipment_section_id', 'order_position', 'dimension', 'thickness', 'translations', 'extra'])]
class Shelf extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'order_position' => 1];

    protected function casts(): array
    {
        return ['order_position' => 'integer', 'dimension' => Dimension::class, 'thickness' => Thickness::class];
    }

    public function getTranslatedSectionAttribute(): string
    {
        return $this->equipmentSection->translated_friendly_name ?? __('equipment.shelf');
    }

    public function getTranslatedNameAttribute(): string
    {
        return $this->getTranslation('name') ?: __('equipment.shelf_name', ['section' => $this->translated_section, 'position' => $this->order_position]);
    }

    /** @return BelongsTo<EquipmentSection, $this> */
    public function equipmentSection(): BelongsTo
    {
        return $this->belongsTo(EquipmentSection::class);
    }

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_shelf')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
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
