<?php

return [
    // Explicitly expose only language groups intended for the frontend.
    'frontend_groups' => ['dashboard', 'bulk_operations', 'global_search', 'changelog', 'profile', 'mobile_tokens', 'security', 'appearance', 'common_ui', 'auth_ui', 'access', 'system_settings', 'system_info', 'background_tasks', 'backup', 'location', 'floor', 'room', 'custom_attribute', 'catalog', 'container', 'equipment', 'person', 'vehicle', 'collection', 'serial_number', 'item', 'measurements', 'image_crop', 'stickers'],
    // Native language labels and optional flag codes used throughout the UI.
    // The default and fallback locales remain in config/app.php.
    'available' => [
        'uk' => ['label' => 'Українська', 'flag' => 'UA'],
        'en' => ['label' => 'English', 'flag' => 'GB'],
    ],
];
