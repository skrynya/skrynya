<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;

final class IconResource extends ReferenceResource
{
    protected function section(): SystemSettingsSection
    {
        return SystemSettingsSection::Icons;
    }

    protected function fields(): array
    {

        return [];
    }
}
