<?php

use App\Authorization\BackgroundTaskAuthorizer;
use App\Tasks\CreateBackup;
use App\Tasks\RebuildEntitySearchIndexes;
use App\Tasks\RebuildItemSearchIndex;
use App\Tasks\RestoreBackup;
use App\Tasks\SyncPermissions;
use Skrynya\Laravel\Permissions\Contracts\PermissionSource;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

$itemSearchEnabled = env('ITEM_SEARCH_DRIVER', 'database') === 'meilisearch' && filled(env('MEILISEARCH_KEY'));

return [
    'table' => 'background_task_runs',
    'id_generator' => ShortflakeIdGenerator::class,
    'tasks' => [SyncPermissions::class, CreateBackup::class, RestoreBackup::class, ...($itemSearchEnabled ? [RebuildItemSearchIndex::class, RebuildEntitySearchIndexes::class] : [])],
    'queue' => [
        'connection' => env('QUEUE_CONNECTION', 'database') === 'database' ? 'background-tasks' : null,
        'name' => env('QUEUE_CONNECTION', 'database') === 'database' ? 'background-tasks' : null,
    ],
    'schedule' => [
        'enabled' => (bool) env('BACKGROUND_TASKS_SCHEDULE_ENABLED', true),
        'timezone' => config('app.timezone'),
        'on_one_server' => false,
        // The parser accepts both cron and DTSTART + RRULE expressions.
        // Minute-level intervals require cron.
        'overrides' => [
            'permissions.sync' => env('BACKGROUND_TASKS_PERMISSIONS_SCHEDULE', '*/15 * * * *'),
            ...($itemSearchEnabled ? ['items.search-reindex' => env('BACKGROUND_TASKS_ITEM_SEARCH_SCHEDULE', '30 3 * * *'), 'entities.search-reindex' => env('BACKGROUND_TASKS_ENTITY_SEARCH_SCHEDULE', '45 3 * * *')] : []),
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
