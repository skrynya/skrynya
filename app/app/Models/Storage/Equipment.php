<?php

namespace App\Models\Storage;

use App\Enums\Storage\StorageUnitOrderType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Pivots\InventoryPivot;
use App\Models\Relations\InventoryMorphs;
use App\Models\Relations\OrganizationMorphTo;
use App\Services\Measurements\DimensionFields;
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
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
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
#[DeleteConfirmation(titleKey: 'equipment.delete_title', descriptionKey: 'equipment.delete_confirm', noticeKeys: ['equipment.delete_notice'])]
#[FormField('friendly_name', new Components\Input, labelKey: 'equipment.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'equipment.code', order: 20, required: true, props: ['maxlength' => 255])]
#[FormField('equipment_type_id', new Components\Select, labelKey: 'equipment.type', order: 30, required: true, props: ['searchable' => true, 'optionAvatarFallback' => 'archive'])]
#[FormField('parent', new Components\Select, labelKey: 'container.parent', order: 40, required: true, props: ['searchable' => true, 'optionAvatarFallback' => 'map-pin'])]
#[FormField('order_type', new Components\Select, labelKey: 'equipment.order_type', order: 50, required: true)]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 60, group: 'dimensions', optionsProvider: DimensionUnitOptions::class, props: DimensionFields::EDITOR_PROPS)]
#[FormField('thickness_mm', new Components\Number, labelKey: 'equipment.thickness_mm', order: 70, group: 'dimensions', props: ['min' => 0.1, 'max' => 1000, 'step' => 0.1])]
#[FormField('icon', new Components\IconPicker, labelKey: 'location.fields.icon', order: 80, group: 'appearance', props: ['fallback' => 'archive'])]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 90, group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('image_header', new Components\LogoPicker, labelKey: 'location.fields.image_header', order: 100, group: 'appearance', props: ['cropAspectRatio' => 2560 / 440, 'maxDimension' => 1600, 'maxBytes' => 393216, 'wide' => true])]
#[SearchableColumns(['friendly_name', 'code'])]
#[SearchableTranslations(['friendly_name', 'name'])]
#[Table('equipments')]
#[Fillable(['code', 'type', 'equipment_type_id', 'order_type', 'friendly_name', 'icon', 'dimension', 'thickness', 'image', 'image_header', 'images', 'parent_type', 'parent_id', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name'])]
class Equipment extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'order_type' => StorageUnitOrderType::TOP_TO_BOTTOM->value, 'icon' => 'archive'];

    protected static function booted(): void
    {
        static::saving(fn (Equipment $model) => InventoryMorphs::validate($model, 'parent_type', 'parent_id', InventoryMorphs::EQUIPMENT_PARENTS, nullable: false));
    }

    public function getTranslatedNameAttribute(): string
    {
        return $this->translated_friendly_name;
    }

    public function getTranslatedFriendlyNameAttribute(): string
    {
        return $this->getTranslation('friendly_name') ?: $this->getTranslation('name') ?: $this->friendly_name;
    }

    public function isInUse(): bool
    {
        return $this->equipmentSections()->exists() || $this->items()->exists() || $this->containers()->exists() || $this->serialNumbers()->exists();
    }

    public function parent(): OrganizationMorphTo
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

    /** @return BelongsToMany<Item, $this, InventoryPivot> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_equipment')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'quantity', 'serial_number_id', 'bundle_instance_id', 'extra', 'translations'])->withTimestamps();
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
