<?php

namespace App\Http\Resources\Api\V1;

use App\Services\Catalog\CatalogAssociations;
use App\Services\Catalog\CatalogFields;
use App\Services\Catalog\CatalogKind;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\Request;

final class CatalogResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        $row = $this->resource;
        $kind = CatalogKind::from($row->getTable());

        return [
            'id' => $row->id, 'organization_id' => $row->organization_id, 'name' => $row->translated_name, 'icon' => $row->icon,
            ...($kind->hasColor() ? ['color' => $row->color] : []),
            ...($kind->hasImage() ? ['image' => app(InventoryMedia::class)->url($row, 'image', true)] : []),
            ...($kind === CatalogKind::Categories ? ['parent_id' => $row->parent_id] : []),
            ...($this->detail ? ['base_name' => $row->name, 'translations' => (object) app(CatalogFields::class)->translationValues($row), ...CatalogAssociations::ids($kind, $row)] : []),
        ];
    }
}
