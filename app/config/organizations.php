<?php

use App\Models\User;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;

return [
    'user_model' => User::class,
    'user_table' => 'users',
    'guard' => 'web',
    'id_generator' => ShortflakeIdGenerator::class,
    'load_migrations' => true,
    'route_parameter' => 'organization',
];
