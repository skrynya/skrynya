<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Country;

final class CountryResource extends ReferenceResource
{
    protected function section(): SystemSettingsSection
    {
        return SystemSettingsSection::Countries;
    }

    protected function fields(): array
    {
        /** @var Country $row */
        $row = $this->resource;

        return ['translated_name' => $row->translated_name, 'code' => $row->code, 'iso3' => $row->iso3,
            'numeric_code' => $row->numeric_code, 'phone_code' => $row->phone_code, 'capital' => $row->capital,
            'translated_capital' => $row->translated_capital, 'is_active' => $row->is_active];
    }
}
