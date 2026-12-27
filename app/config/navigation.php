<?php

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\Room\Room;

return [
    'footer' => [
        'system_info' => ['icon' => 'info', 'scope' => 'global', 'permission' => 'system_info.view', 'route' => 'system-info.index'],
    ],
    // Entries without implemented routes stay configured but hidden until their route exists.
    'groups' => [
        'management' => [
            'dashboard' => ['icon' => 'chart-pie', 'route' => 'dashboard'],
            'background_tasks' => ['icon' => 'clipboard-check', 'scope' => 'tasks', 'permission' => 'view', 'route' => 'background-tasks.index'],
            'print_templates' => ['icon' => 'printer', 'scope' => 'organization', 'permission' => 'print_templates.view', 'route' => 'print-templates.index'],
            'system_settings' => ['icon' => 'settings', 'scope' => 'global', 'any_permission' => SystemSettingsSection::permissions(), 'route' => 'system-settings.index'],
        ],
        'users_and_roles' => [
            'access' => ['icon' => 'biskit:shield-key', 'scope' => 'global', 'any_permission' => ['users.view', 'roles.view', 'permissions.view'], 'route' => 'access.index'],
        ],
        'storage' => [
            'floors' => ['icon' => 'layers', 'scope' => 'organization', 'all_permissions' => ['locations.view', 'floors.view'], 'route' => 'floors.index'],
            'rooms' => ['icon' => Room::DEFAULT_ICON, 'scope' => 'organization', 'all_permissions' => ['locations.view', 'floors.view', 'rooms.view'], 'route' => 'rooms.index'],
            'equipments' => ['icon' => 'archive', 'scope' => 'organization', 'permission' => 'equipments.view', 'route' => 'equipments.index'],
            'containers' => ['icon' => 'box', 'scope' => 'organization', 'permission' => 'containers.view', 'route' => 'containers.index'],
            'persons' => ['icon' => 'user-round', 'scope' => 'organization', 'permission' => 'persons.view', 'route' => 'persons.index'],
            'vehicles' => ['icon' => 'car', 'scope' => 'organization', 'permission' => 'vehicles.view', 'route' => 'vehicles.index'],
        ],
        'items_database' => [
            'items' => ['icon' => 'package', 'scope' => 'organization', 'permission' => 'items.view', 'route' => 'items.index'],
            'serial_numbers' => ['icon' => 'hash', 'scope' => 'organization', 'permission' => 'serial_numbers.view', 'route' => 'serial-numbers.index'],
            'collections' => ['icon' => 'disc', 'scope' => 'organization', 'permission' => 'collections.view', 'route' => 'item-collections.index'],
        ],
        'customisation' => [
            'brands' => ['icon' => 'award', 'scope' => 'organization', 'permission' => 'brands.view', 'route' => 'brands.index'],
            'categories' => ['icon' => 'book-open', 'scope' => 'organization', 'permission' => 'categories.view', 'route' => 'categories.index'],
            'tags' => ['icon' => 'tag', 'scope' => 'organization', 'permission' => 'tags.view', 'route' => 'tags.index'],
            'custom_attributes' => ['icon' => 'sliders-horizontal', 'scope' => 'organization', 'permission' => 'custom_attributes.view', 'route' => 'custom-attributes.index'],
            'types' => ['icon' => 'boxes', 'children' => [
                'item_types' => ['icon' => 'layers', 'scope' => 'organization', 'permission' => 'item_types.view', 'route' => 'item-types.index'],
                'container_types' => ['icon' => 'box', 'scope' => 'organization', 'permission' => 'container_types.view', 'route' => 'container-types.index'],
                'equipment_types' => ['icon' => 'archive', 'scope' => 'organization', 'permission' => 'equipment_types.view', 'route' => 'equipment-types.index'],
            ]],
        ],
    ],
];
