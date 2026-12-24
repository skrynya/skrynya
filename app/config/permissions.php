<?php

use Skrynya\Laravel\Permissions\Storage\DatabasePermissionStore;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

return [
    'discovery' => [
        'classes' => [],
        'paths' => [
            'App\\Authorization' => app_path('Authorization'),
            'App\\Http\\Controllers' => app_path('Http/Controllers'),
            'App\\Policies' => app_path('Policies'),
            'App\\Tasks' => app_path('Tasks'),
        ],
    ],
    'store' => DatabasePermissionStore::class,
    'connection' => null,
    'stores' => [
        'global' => [
            'table' => 'permissions',
            'id_generator' => ShortflakeIdGenerator::class,
            'timestamps' => true,
        ],
        'organization' => [
            'table' => 'organization_permissions',
            'id_generator' => ShortflakeIdGenerator::class,
            'timestamps' => true,
        ],
    ],
    'schedule' => [
        'enabled' => false, // Scheduled through Background Tasks; onboarding still synchronizes directly.
        'cron' => '*/15 * * * *',
        'lock_minutes' => 30,
    ],
];
