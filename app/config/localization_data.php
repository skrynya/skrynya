<?php

use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

return [
    'load_migrations' => true,
    'id_generator' => ShortflakeIdGenerator::class,
    'countries_table' => 'countries',
    'currencies_table' => 'currencies',
    'country_currency_table' => 'country_currency',
    'countries_file' => null,
    'currencies_file' => null,
    'onboarding' => [
        // CatalogStep composes the package step; do not register a separate wizard step.
        'enabled' => false,
        'step' => null,
        'icons' => [
            'countries' => 'globe',
            'currencies' => 'coins',
        ],
    ],
];
