<?php

namespace App\Services\Organizations;

use App\Settings\AppearanceSettings;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationPresentation
{
    public static function qrLogo(Organization $organization): ?string
    {
        $logo = $organization->getExtraKey('qr_logo');

        return is_string($logo) && str_starts_with($logo, 'data:image/png;base64,') ? $logo : null;
    }

    /** @return array{id: int, name: string, icon: string|null, logo: string|null, accentColor: string|null} */
    public static function summary(Organization $organization): array
    {
        $logo = $organization->getExtraKey('logo');
        $icon = $organization->getExtraKey('icon');

        return [
            'id' => $organization->id,
            'accentColor' => AppearanceSettings::accent($organization->getExtraKey('accent_color')),
            'name' => $organization->translated_name,
            'icon' => is_string($icon) ? $icon : null,
            'logo' => is_string($logo) && str_starts_with($logo, 'data:image/png;base64,') ? $logo : null,
        ];
    }
}
