<?php

namespace App\Services\SystemSettings;

use App\Authorization\NavigationPermissions;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\User;

final readonly class SystemSettingsNavigation
{
    public function __construct(private NavigationPermissions $permissions) {}

    /** @return list<array{key: string, icon: string, label: string, href: string, count: int|null}> */
    public function tabs(User $user): array
    {
        $granted = $this->permissions->global($user);

        return array_values(array_map(
            fn (SystemSettingsSection $section) => [
                'key' => $section->value,
                'icon' => $section->icon(),
                'label' => __('system_settings.sections.'.$section->value),
                'href' => $section->href(),
                'count' => $section === SystemSettingsSection::Appearance ? null : $section->model()::query()->count(),
            ],
            array_filter(SystemSettingsSection::cases(), fn (SystemSettingsSection $section) => in_array($section->permission(), $granted, true)),
        ));
    }
}
