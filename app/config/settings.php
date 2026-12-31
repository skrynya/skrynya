<?php

use App\Settings\AppearanceSettings;
use App\Settings\StickerPaletteSettings;
use Skrynya\Laravel\Settings\Scopes\GlobalScopeResolver;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

return [
    'table' => 'app_settings',
    'connection' => null,
    'load_migrations' => true,
    'id_generator' => ShortflakeIdGenerator::class,
    'scope_resolver' => GlobalScopeResolver::class,
    'definitions' => [AppearanceSettings::class, StickerPaletteSettings::class],
    'allow_undefined' => false,
    'cache' => true,
];
