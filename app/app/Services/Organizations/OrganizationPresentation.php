<?php

namespace App\Services\Organizations;

use App\Settings\AppearanceSettings;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationPresentation
{
    public static function qrLogo(Organization $organization): ?string
    {
        return self::image($organization, 'qr_logo');
    }

    /** @return array{id: int, name: string, icon: string|null, logo: string|null, accentColor: string|null} */
    public static function summary(Organization $organization): array
    {
        $icon = $organization->getExtraKey('icon');

        return [
            'id' => $organization->id,
            'accentColor' => AppearanceSettings::accent($organization->getExtraKey('accent_color')),
            'name' => $organization->translated_name,
            'icon' => is_string($icon) ? $icon : null,
            'logo' => self::image($organization, 'logo'),
        ];
    }

    public static function image(Organization $organization, string $field): ?string
    {
        $value = $organization->getExtraKey($field);

        return is_string($value) && str_starts_with($value, 'data:image/png;base64,') ? $value : null;
    }
}
