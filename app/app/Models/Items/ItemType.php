<?php

namespace App\Models\Items;

use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property string|null $description
 * @property string $icon
 * @property string $color
 * @property string|null $badge_class
 * @property bool $is_physical
 * @property bool $allows_fractional_quantity
 * @property bool $requires_serial_number
 * @property bool $requires_expiration_date
 * @property bool $requires_parent
 * @property bool $can_contain_items
 * @property bool $supports_bundle_components
 * @property bool $can_attach_to_storage_locations
 * @property bool $is_active
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string|null $translated_description
 * @property-read Organization $organization
 * @property-read Collection<int, Item> $items
 * @property-read Collection<int, CustomAttribute> $customAttributes
 */
#[Table('item_types')]
#[Fillable(['name', 'code', 'description', 'icon', 'color', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
#[ExtraField('badge_class', cast: 'string')]
#[ExtraField('is_physical', cast: 'boolean', default: true)]
#[ExtraField('allows_fractional_quantity', cast: 'boolean', default: false)]
#[ExtraField('requires_serial_number', cast: 'boolean', default: false)]
#[ExtraField('requires_expiration_date', cast: 'boolean', default: false)]
#[ExtraField('requires_parent', cast: 'boolean', default: false)]
#[ExtraField('can_contain_items', cast: 'boolean', default: false)]
#[ExtraField('supports_bundle_components', cast: 'boolean', default: false)]
#[ExtraField('can_attach_to_storage_locations', cast: 'boolean', default: true)]
#[ExtraField('is_active', cast: 'boolean', default: true)]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/item_types.json', key: 'code', group: 'item_types', icon: 'package')]
class ItemType extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'item_type_id');
    }

    /** @return BelongsToMany<CustomAttribute, $this, InventoryPivot> */
    public function customAttributes(): BelongsToMany
    {
        return $this->belongsToMany(CustomAttribute::class, 'item_type_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }
}
