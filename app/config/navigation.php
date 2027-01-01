<?php

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\Room\Room;

return [
    'footer' => [
        'changelog' => ['icon' => 'history', 'route' => 'changelog.index'],
        'system_info' => ['icon' => 'info', 'scope' => 'global', 'permission' => PermissionNames::SYSTEM_INFO_VIEW, 'route' => 'system-info.index'],
    ],
    // Entries without implemented routes stay configured but hidden until their route exists.
    'groups' => [
        'management' => [
            'dashboard' => ['icon' => 'chart-pie', 'route' => 'dashboard'],
            'backups' => ['icon' => 'database-backup', 'scope' => 'global', 'permission' => PermissionNames::BACKUPS_VIEW, 'route' => 'backups.index'],
            'background_tasks' => ['icon' => 'clipboard-check', 'scope' => 'tasks', 'permission' => 'view', 'route' => 'background-tasks.index'],
            'print_templates' => ['icon' => 'printer', 'scope' => 'organization', 'permission' => PermissionNames::PRINT_TEMPLATES_VIEW, 'route' => 'print-templates.index'],
            'system_settings' => ['icon' => 'settings', 'scope' => 'global', 'any_permission' => SystemSettingsSection::permissions(), 'route' => 'system-settings.index'],
        ],
        'users_and_roles' => [
            'access' => ['icon' => 'biskit:shield-key', 'scope' => 'global', 'any_permission' => [PermissionNames::USERS_VIEW, PermissionNames::ROLES_VIEW, PermissionNames::PERMISSIONS_VIEW], 'route' => 'access.index'],
        ],
        'storage' => [
            'floors' => ['icon' => 'layers', 'scope' => 'organization', 'all_permissions' => OrganizationAccessRequirements::FLOORS_VIEW, 'route' => 'floors.index'],
            'rooms' => ['icon' => Room::DEFAULT_ICON, 'scope' => 'organization', 'all_permissions' => OrganizationAccessRequirements::ROOMS_VIEW, 'route' => 'rooms.index'],
            'equipments' => ['icon' => 'archive', 'scope' => 'organization', 'permission' => PermissionNames::EQUIPMENTS_VIEW, 'route' => 'equipments.index'],
            'containers' => ['icon' => 'box', 'scope' => 'organization', 'permission' => PermissionNames::CONTAINERS_VIEW, 'route' => 'containers.index'],
        ],
        'people_and_transport' => [
            'persons' => ['icon' => 'user-round', 'scope' => 'organization', 'permission' => PermissionNames::PERSONS_VIEW, 'route' => 'persons.index'],
            'vehicles' => ['icon' => 'car', 'scope' => 'organization', 'permission' => PermissionNames::VEHICLES_VIEW, 'route' => 'vehicles.index'],
        ],
        'items_database' => [
            'items' => ['icon' => 'package', 'scope' => 'organization', 'permission' => PermissionNames::ITEMS_VIEW, 'route' => 'items.index'],
            'serial_numbers' => ['icon' => 'hash', 'scope' => 'organization', 'all_permissions' => [PermissionNames::ITEMS_VIEW, PermissionNames::SERIAL_NUMBERS_VIEW], 'route' => 'serial-numbers.index'],
            'collections' => ['icon' => 'disc', 'scope' => 'organization', 'permission' => PermissionNames::COLLECTIONS_VIEW, 'route' => 'item-collections.index'],
        ],
        'customisation' => [
            'brands' => ['icon' => 'award', 'scope' => 'organization', 'permission' => PermissionNames::BRANDS_VIEW, 'route' => 'brands.index'],
            'categories' => ['icon' => 'book-open', 'scope' => 'organization', 'permission' => PermissionNames::CATEGORIES_VIEW, 'route' => 'categories.index'],
            'tags' => ['icon' => 'tag', 'scope' => 'organization', 'permission' => PermissionNames::TAGS_VIEW, 'route' => 'tags.index'],
            'custom_attributes' => ['icon' => 'sliders-horizontal', 'scope' => 'organization', 'permission' => PermissionNames::CUSTOM_ATTRIBUTES_VIEW, 'route' => 'custom-attributes.index'],
            'types' => ['icon' => 'boxes', 'children' => [
                'item_types' => ['icon' => 'layers', 'scope' => 'organization', 'permission' => PermissionNames::ITEM_TYPES_VIEW, 'route' => 'item-types.index'],
                'container_types' => ['icon' => 'box', 'scope' => 'organization', 'permission' => PermissionNames::CONTAINER_TYPES_VIEW, 'route' => 'container-types.index'],
                'equipment_types' => ['icon' => 'archive', 'scope' => 'organization', 'permission' => PermissionNames::EQUIPMENT_TYPES_VIEW, 'route' => 'equipment-types.index'],
            ]],
        ],
    ],
];
