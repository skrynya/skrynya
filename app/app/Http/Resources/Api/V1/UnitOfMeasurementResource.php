<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\UnitOfMeasurement;

final class UnitOfMeasurementResource extends ReferenceResource
{
    protected function section(): SystemSettingsSection
    {
        return SystemSettingsSection::Units;
    }

    /** @return array<string, mixed> */
    protected function fields(): array
    {
        /** @var UnitOfMeasurement $row */
        $row = $this->resource;

        return ['translated_name' => $row->translated_name, 'short_name' => $row->short_name,
            'translated_short_name' => $row->translated_short_name, 'icon' => $row->icon, 'unit_of_measurement_type_id' => $row->unit_of_measurement_type_id, 'allows_fractional_quantity' => $row->allowsFractionalQuantity()];
    }
}
