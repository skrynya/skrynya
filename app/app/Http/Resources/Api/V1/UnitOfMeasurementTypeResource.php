<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\UnitOfMeasurementType;

final class UnitOfMeasurementTypeResource extends ReferenceResource
{
    protected function section(): SystemSettingsSection
    {
        return SystemSettingsSection::UnitTypes;
    }

    protected function fields(): array
    {
        /** @var UnitOfMeasurementType $row */
        $row = $this->resource;

        return ['translated_name' => $row->translated_name, 'code' => $row->code, 'description' => $row->description,
            'translated_description' => $row->translated_description, 'icon' => $row->icon, 'color' => $row->color, 'is_active' => $row->is_active];
    }
}
