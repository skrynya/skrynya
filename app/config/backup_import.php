<?php

return [
    'storage' => [
        'disk' => env('BACKUP_IMPORT_DISK', 'backup_private'),
        'prefix' => env('BACKUP_IMPORT_PREFIX', 'backups'),
    ],
    'export' => [],
    'import' => ['profiles' => []],
    // Dependency order. Operational queues, cache, sessions, tokens and passkeys are never restored.
    'datasets' => [
        'users' => ['except' => ['remember_token']],
        'permissions' => [], 'roles' => [], 'role_has_permissions' => [], 'model_has_permissions' => [], 'model_has_roles' => [],
        'organizations' => [], 'organization_permissions' => [], 'organization_roles' => [],
        'organization_user' => [], 'organization_permission_user' => [], 'organization_role_permission' => [], 'organization_role_user' => [],
        'currencies' => [], 'countries' => [], 'country_currency' => [], 'icon_categories' => [], 'icons' => [],
        'unit_of_measurement_types' => [], 'unit_of_measurements' => [],
        'brands' => [], 'categories' => [], 'tags' => [], 'item_types' => [], 'custom_attributes' => [],
        'locations' => [], 'floors' => [], 'rooms' => [], 'container_types' => [], 'equipment_types' => [],
        'containers' => [], 'equipments' => [], 'equipment_sections' => [], 'shelfs' => [], 'persons' => [], 'vehicles' => [],
        'item_variant_groups' => [], 'item_variant_group_axes' => [], 'items' => [],
        'item_bundle_components' => [], 'item_bundle_instances' => [], 'serial_numbers' => [], 'item_collections' => [],
        'brand_category' => [], 'item_category_pivot' => [], 'item_tag_pivot' => [], 'item_collection_pivot' => [],
        'category_custom_attribute' => [], 'tag_custom_attribute' => [], 'item_type_custom_attribute' => [],
        'item_room' => [], 'item_container' => [], 'item_equipment' => [], 'item_shelf' => [], 'item_person' => [], 'item_vehicle' => [],
        'container_person_ownerships' => [], 'item_person_allocations' => [], 'serial_number_person_ownerships' => [],
        'layout_positions' => [], 'vehicle_stock_revisions' => [], 'directory_photos' => [], 'print_templates' => [], 'notifications' => [],
        'borrowed_media_objects' => [], 'layout_epochs' => [], 'app_settings' => [], 'onboarding_installation' => [], 'changelogs' => [],
    ],
    'archive' => [
        'encryption_key' => env('BACKUP_IMPORT_ENCRYPTION_KEY'),
        'max_bytes' => 536870912,
        'max_expanded_bytes' => 2147483648,
        'max_table_bytes' => 536870912,
        'max_row_bytes' => 4194304,
        'max_media_bytes' => 1073741824,
        'max_media_files' => 20000,
    ],
];
