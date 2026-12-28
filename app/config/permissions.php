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
    // Definition metadata only. Effective role and user grants remain uncached.
    'catalog_cache' => [
        'enabled' => env('PERMISSIONS_CATALOG_CACHE_ENABLED', true),
        'store' => env('PERMISSIONS_CATALOG_CACHE_STORE'), // Redis via CACHE_STORE in Docker.
        'key' => 'skrynya:permissions:catalog:v1',
        'ttl' => (int) env('PERMISSIONS_CATALOG_CACHE_TTL', 900),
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
