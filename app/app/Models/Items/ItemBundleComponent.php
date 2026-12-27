<?php

namespace App\Models\Items;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $bundle_item_id
 * @property int $component_item_id
 * @property int $position
 * @property numeric-string $quantity
 */
#[Fillable(['component_item_id', 'quantity', 'position'])]
class ItemBundleComponent extends Model
{
    use BelongsToOrganization, HasShortflakeId;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'position' => 'integer'];
    }

    /** @return BelongsTo<Item, $this> */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'bundle_item_id');
    }

    /** @return BelongsTo<Item, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'component_item_id');
    }
}
