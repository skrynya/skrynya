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
        'enabled' => true,
        'cron' => '*/15 * * * *',
        'lock_minutes' => 30,
    ],
];
