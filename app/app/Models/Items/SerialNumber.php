<?php

namespace App\Models\Items;

use App\Enums\Items\SerialNumberStatus;
use App\Forms\Attributes\DeleteConfirmation;
use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Http\Resources\Api\V1\Fields\DimensionResolver;
use App\Http\Resources\Api\V1\Fields\InventoryMediaResolver;
use App\Models\Concerns\HasInventoryMedia;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Relations\InventoryMorphs;
use App\Models\Relations\OrganizationMorphTo;
use App\Models\Values\ExtraDimension;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $serial_number
 * @property int $item_id
 * @property int|null $bundle_instance_id
 * @property-read ItemBundleInstance|null $bundleInstance
 * @property string|null $location_type
 * @property int|null $location_id
 * @property SerialNumberStatus $status
 * @property string|null $image
 * @property ExtraDimension|null $dimension
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read bool $is_attached
 * @property-read Model|null $location
 * @property-read Organization $organization
 * @property-read Item $item
 */
#[DeleteConfirmation(titleKey: 'serial_number.delete', descriptionKey: 'serial_number.delete_confirm', noticeKeys: ['serial_number.delete_notice'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('serial_number')]
#[ResourceField('item_id')]
#[ResourceField('status')]
#[ResourceField('image', resolver: InventoryMediaResolver::class)]
#[ResourceField('dimension', detail: true, resolver: DimensionResolver::class)]
#[ResourceField('is_attached')]
#[FormField('item_id', new Components\Select, labelKey: 'serial_number.item', order: 10, group: 'general', required: true, props: ['searchable' => true, 'optionAvatarFallback' => 'package'])]
#[FormField('serial_number', new Components\Input, labelKey: 'item.serial_number', order: 20, group: 'general', required: true, props: ['maxlength' => 255])]
#[FormField('status', new Components\Select, labelKey: 'location.status', order: 30, group: 'general', required: true)]
#[FormField('image', new Components\LogoPicker, labelKey: 'location.fields.image', order: 40, group: 'appearance', props: ['cropAspectRatio' => 1])]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 50, group: 'dimensions', optionsProvider: DimensionUnitOptions::class, props: DimensionFields::EDITOR_PROPS)]
#[SearchableColumns(['serial_number'])]
#[Table('serial_numbers')]
#[Fillable(['serial_number', 'item_id', 'location_type', 'location_id', 'status', 'image', 'dimension', 'translations', 'extra'])]
#[Appends(['is_attached'])]
#[ExtraField('image', cast: 'string')]
#[ExtraField('dimension', cast: ExtraDimension::class)]
class SerialNumber extends Model implements InventoryMediaOwner
{
    use BelongsToOrganization, HasExtraData, HasInventoryMedia, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'status' => SerialNumberStatus::AVAILABLE->value];

    protected static function booted(): void
    {
        static::saving(fn (SerialNumber $model) => InventoryMorphs::validate($model, 'location_type', 'location_id', InventoryMorphs::SERIAL_LOCATIONS, nullable: true));
    }

    public function inventoryMediaRouteParameter(): string
    {
        return 'serial';
    }

    public function location(): OrganizationMorphTo
    {
        return InventoryMorphs::to($this, 'location', 'location_type', 'location_id', InventoryMorphs::SERIAL_LOCATIONS);
    }

    protected function casts(): array
    {
        return ['status' => SerialNumberStatus::class];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<ItemBundleInstance, $this> */
    public function bundleInstance(): BelongsTo
    {
        return $this->belongsTo(ItemBundleInstance::class, 'bundle_instance_id');
    }

    public function getIsAttachedAttribute(): bool
    {
        return $this->location_id !== null || $this->bundle_instance_id !== null;
    }

    /** @param Builder<SerialNumber> $query
     * @return Builder<SerialNumber>
     */
    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->whereNull('location_id')->whereNull('bundle_instance_id')->where('status', SerialNumberStatus::AVAILABLE->value);
    }

    /** @param Builder<SerialNumber> $query
     * @return Builder<SerialNumber>
     */
    #[Scope]
    protected function attached(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNotNull('location_id')->orWhereNotNull('bundle_instance_id'));
    }
}
