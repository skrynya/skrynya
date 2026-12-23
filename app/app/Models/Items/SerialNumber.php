<?php

namespace App\Models\Items;

use App\Enums\SerialNumberStatus;
use App\Models\Values\ExtraDimension;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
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
 * @property-read Organization $organization
 * @property-read Item $item
 */
#[Table('serial_numbers')]
#[Fillable(['serial_number', 'item_id', 'location_type', 'location_id', 'status', 'translations', 'extra'])]
#[Appends(['is_attached'])]
#[ExtraField('image', cast: 'string')]
#[ExtraField('dimension', cast: ExtraDimension::class)]
class SerialNumber extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'status' => SerialNumberStatus::AVAILABLE->value];

    protected function casts(): array
    {
        return ['status' => SerialNumberStatus::class];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function getIsAttachedAttribute(): bool
    {
        return $this->location_id !== null;
    }

    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->whereNull('location_id')->where('status', SerialNumberStatus::AVAILABLE->value);
    }

    #[Scope]
    protected function attached(Builder $query): Builder
    {
        return $query->whereNotNull('location_id');
    }
}
