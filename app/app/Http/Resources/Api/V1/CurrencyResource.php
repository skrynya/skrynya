<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Currency;

final class CurrencyResource extends ReferenceResource
{
    protected function section(): SystemSettingsSection
    {
        return SystemSettingsSection::Currencies;
    }

    protected function fields(): array
    {
        /** @var Currency $row */
        $row = $this->resource;

        return ['translated_name' => $row->translated_name, 'code' => $row->code, 'sign' => $row->sign, 'icon' => $row->icon];
    }
}
