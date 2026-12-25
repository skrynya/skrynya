<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Items\CustomAttribute;
use App\Services\CustomAttributes\AttributeFields;
use App\Services\CustomAttributes\AttributeOptions;
use App\Services\CustomAttributes\AttributeScopes;
use Illuminate\Http\Request;

/** @mixin CustomAttribute */
final class CustomAttributeResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        /** @var CustomAttribute $row */
        $row = $this->resource;

        return [
            'id' => $row->id, 'organization_id' => $row->organization_id, 'name' => $row->translated_name,
            'code' => $row->code, 'type' => $row->type->value, 'icon' => $row->icon, 'is_active' => $row->is_active,
            'is_required' => $row->is_required, 'is_filterable' => $row->is_filterable, 'is_searchable' => $row->is_searchable,
            'is_global' => $row->isGlobal(), 'sort_order' => $row->sort_order,
            ...($this->detail ? [
                'base_name' => $row->name, 'description' => $row->description, 'translated_description' => $row->translated_description,
                'default_value' => $row->default_value, 'unit_of_measurement_id' => $row->unit_of_measurement_id,
                'min' => $row->min, 'max' => $row->max, 'step' => $row->step,
                'options' => app(AttributeOptions::class)->rows($row),
                'translations' => (object) app(AttributeFields::class)->translationValues($row),
                ...AttributeScopes::ids($row),
            ] : []),
        ];
    }
}
