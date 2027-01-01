<?php

use App\Common\AppVersion;
use Skrynya\Laravel\Changelog\Enums\ChangelogCategory;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;
use Skrynya\Laravel\Versioning\Schemes\CalendarVersion;

return [
    'directory' => resource_path('releases'),

    // Select a VersionScheme implementation (calendar releases for Skrynya).
    'version_scheme' => CalendarVersion::class,

    // The application version is declared once in AppVersion.
    'current_version' => AppVersion::VERSION,

    'locales' => ['en', 'uk'],
    'fallback_locale' => 'en',
    'categories' => ChangelogCategory::values(),

    // Set before the first migration; keep stable across deployments and rollbacks.
    'table' => 'changelogs',
    'load_migrations' => true,

    // Set before first migrate, e.g. \Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator::class.
    'id_generator' => ShortflakeIdGenerator::class,

    // Optional cron expression. The sync command can also run at deployment.
    'schedule' => null,

    // Additional middleware for the explicitly registered read-only routes.
    'middleware' => [],
];
