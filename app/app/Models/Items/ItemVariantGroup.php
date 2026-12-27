<?php

namespace App\Models\Items;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * A catalog family, never an inventory item or a stock holder.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property-read Collection<int, CustomAttribute> $axes
 * @property-read Collection<int, Item> $variants
 */
#[Table('item_variant_groups')]
#[Fillable(['name'])]
class ItemVariantGroup extends Model
{
    use BelongsToOrganization, HasShortflakeId, HasUserStamps;

    /** @return HasMany<Item, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(Item::class, 'variant_group_id');
    }

    /** @return BelongsToMany<CustomAttribute, $this> */
    public function axes(): BelongsToMany
    {
        return $this->belongsToMany(CustomAttribute::class, 'item_variant_group_axes', 'variant_group_id', 'custom_attribute_id')
            ->withPivot('position')->orderByPivot('position');
    }
}
