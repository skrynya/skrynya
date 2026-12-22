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
        'enabled' => true,
        'step' => null, // One-based position; null appends after host steps.
        'icons' => [
            'countries' => 'flag',
            'currencies' => 'coins',
        ],
    ],
];
