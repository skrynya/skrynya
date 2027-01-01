<?php

namespace App\Models\Items;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\LoadedRelationIdsResolver;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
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
#[DeleteConfirmation(titleKey: 'catalog.item_type.delete_title', descriptionKey: 'catalog.item_type.delete_confirm', noticeKeys: ['catalog.item_type.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('organization_id')]
#[ResourceField('code')]
#[ResourceField('icon')]
#[ResourceField('color')]
#[ResourceField('is_active')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('description', source: 'translated_description', detail: true)]
#[ResourceField('base_name', source: 'name', detail: true)]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[ResourceField('is_physical')]
#[ResourceField('allows_fractional_quantity')]
#[ResourceField('requires_serial_number')]
#[ResourceField('requires_expiration_date')]
#[ResourceField('requires_parent')]
#[ResourceField('can_contain_items')]
#[ResourceField('supports_bundle_components')]
#[ResourceField('can_attach_to_storage_locations')]
#[ResourceField('custom_attribute_ids', source: 'customAttributes', detail: true, resolver: LoadedRelationIdsResolver::class)]
#[SearchableColumns(['name', 'code', 'description'])]
#[SearchableTranslations(['name', 'description'])]
#[FormField('name', new Components\Input, labelKey: 'catalog.fields.name', order: 10, group: 'general', required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'catalog.fields.code', order: 20, group: 'general', required: true, props: ['maxlength' => 255])]
#[FormField('description', new Components\Textarea, labelKey: 'location.fields.description', order: 30, group: 'general', translatable: true, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('color', new Components\Color, labelKey: 'catalog.fields.color', order: 40, group: 'appearance', required: true)]
#[FormField('icon', new Components\IconPicker, labelKey: 'catalog.fields.icon', order: 50, group: 'appearance', required: true, props: ['fallback' => 'package'])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'location.fields.is_active', order: 60, group: 'configuration')]
#[FormField('is_physical', new Components\SwitchInput, labelKey: 'catalog.fields.is_physical', order: 70, group: 'configuration')]
#[FormField('allows_fractional_quantity', new Components\SwitchInput, labelKey: 'catalog.fields.allows_fractional_quantity', order: 71, group: 'configuration')]
#[FormField('requires_serial_number', new Components\SwitchInput, labelKey: 'catalog.fields.requires_serial_number', order: 72, group: 'configuration')]
#[FormField('requires_expiration_date', new Components\SwitchInput, labelKey: 'catalog.fields.requires_expiration_date', order: 73, group: 'configuration')]
#[FormField('requires_parent', new Components\SwitchInput, labelKey: 'catalog.fields.requires_parent', order: 74, group: 'configuration')]
#[FormField('can_contain_items', new Components\SwitchInput, labelKey: 'catalog.fields.can_contain_items', order: 75, group: 'configuration')]
#[FormField('supports_bundle_components', new Components\SwitchInput, labelKey: 'catalog.fields.supports_bundle_components', order: 76, group: 'configuration')]
#[FormField('can_attach_to_storage_locations', new Components\SwitchInput, labelKey: 'catalog.fields.can_attach_to_storage_locations', order: 77, group: 'configuration')]
#[FormField('custom_attribute_ids', new Components\MultiSelect, labelKey: 'catalog.fields.custom_attribute_ids', order: 90, group: 'general', props: ['optionAvatarFallback' => 'sliders-horizontal'])]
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
    use BelongsToOrganization, DatabaseSearchable, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'color' => '#64748b', 'icon' => 'package'];

    public function isInUse(): bool
    {
        return $this->items()->exists();
    }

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
