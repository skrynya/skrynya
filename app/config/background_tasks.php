<?php

use App\Authorization\BackgroundTaskAuthorizer;
use App\Tasks\SyncPermissions;
use Skrynya\Laravel\Permissions\Contracts\PermissionSource;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

return [
    'table' => 'background_task_runs',
    'id_generator' => ShortflakeIdGenerator::class,
    'tasks' => [SyncPermissions::class],
    'schedule' => [
        'enabled' => (bool) env('BACKGROUND_TASKS_SCHEDULE_ENABLED', true),
        'timezone' => config('app.timezone'),
        'on_one_server' => false,
        // The parser accepts both cron and DTSTART + RRULE expressions.
        // Minute-level intervals require cron.
        'overrides' => [
            'permissions.sync' => env('BACKGROUND_TASKS_PERMISSIONS_SCHEDULE', '*/15 * * * *'),
        ],
        'scopes' => null,
        'parameters' => [],
        'retention_days' => null,
    ],
    'permissions' => [
        // Older releases support explicit Permission attributes, but not sources.
        'enabled' => interface_exists(PermissionSource::class),
        'guard' => 'web',
    ],
    // Skrynya registers routes inside its existing web and mobile middleware groups.
    'api' => [
        'enabled' => false,
        'authorizer' => BackgroundTaskAuthorizer::class,
    ],
];
