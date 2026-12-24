<?php

namespace App\Models\Items;

use App\Enums\Items\CustomAttributeType;
use App\Models\General\UnitOfMeasurement;
use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $code
 * @property CustomAttributeType $type
 * @property list<string>|null $item_types
 * @property list<string>|null $options
 * @property int|null $unit_of_measurement_id
 * @property string|null $default_value
 * @property string $icon
 * @property string|null $description
 * @property bool $is_required
 * @property bool $is_filterable
 * @property bool $is_searchable
 * @property bool $is_active
 * @property int $sort_order
 * @property float|null $min
 * @property float|null $max
 * @property float|null $step
 * @property array<string, string>|null $option_icons
 * @property array<string, string>|null $option_colors
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read string|null $translated_description
 * @property-read array<string, string> $translated_options
 * @property-read Organization $organization
 * @property-read UnitOfMeasurement|null $unitOfMeasurement
 * @property-read Collection<int, ItemType> $applicableItemTypes
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Tag> $tags
 */
#[Table('custom_attributes')]
#[Fillable(['name', 'code', 'type', 'item_types', 'options', 'unit_of_measurement_id', 'default_value', 'icon', 'description', 'is_required', 'is_filterable', 'is_searchable', 'is_active', 'sort_order', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural', 'translated_description', 'translated_options'])]
#[ExtraField('min', cast: 'float')]
#[ExtraField('max', cast: 'float')]
#[ExtraField('step', cast: 'float')]
#[ExtraField('option_icons', cast: 'array')]
#[ExtraField('option_colors', cast: 'array')]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/custom_attributes.json', key: 'code', group: 'custom_attributes', after: [ItemType::class, Category::class, Tag::class], icon: 'sliders-horizontal')]
class CustomAttribute extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'is_required' => false, 'is_filterable' => true, 'is_searchable' => true, 'is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['type' => CustomAttributeType::class, 'item_types' => 'array', 'options' => 'array', 'is_required' => 'boolean', 'is_filterable' => 'boolean', 'is_searchable' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<UnitOfMeasurement, $this> */
    public function unitOfMeasurement(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class);
    }

    /** @return BelongsToMany<ItemType, $this> */
    public function applicableItemTypes(): BelongsToMany
    {
        return $this->belongsToMany(ItemType::class, 'item_type_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }
}
