<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Shelf;
use App\Services\Inventory\InventoryMedia;
use App\Services\Search\SearchEntity;
use Illuminate\Database\Eloquent\Model;

/** A search hit is a compact entity reference, not a web navigation entry. */
final class SearchResultResource
{
    /** @return array<string,mixed> */
    public static function present(SearchEntity $entity, Model $row): array
    {
        return [
            'id' => (int) $row->getKey(),
            'name' => $entity->name($row),
            'code' => $row->getAttribute('code'),
            'icon' => $row->getAttribute('icon') ?: $entity->icon,
            'image' => $row instanceof InventoryMediaOwner ? app(InventoryMedia::class)->url($row, 'image', api: true) : null,
            'parent_type' => match (true) {
                $row instanceof Shelf => 'equipment',
                $row instanceof SerialNumber => 'item',
                default => null,
            },
            'parent_id' => match (true) {
                $row instanceof Shelf => $row->equipmentSection->equipment_id,
                $row instanceof SerialNumber => $row->item_id,
                default => null,
            },
        ];
    }
}
