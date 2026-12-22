<?php

use App\Models\User;
use Skrynya\Laravel\Userstamps\Actors\AuthActorResolver;
use Skrynya\Laravel\Userstamps\Enums\UserKeyType;

return [
    // Null uses the authentication provider of the configured/default guard.
    'user_model' => User::class,
    'guard' => null,

    // Match the actual user table and key before the first migration.
    'user_table' => 'users',
    'user_key' => 'id',
    'user_key_type' => UserKeyType::BigInteger->value,

    'created_by_column' => 'created_by_id',
    'updated_by_column' => 'updated_by_id',

    'actor_resolver' => AuthActorResolver::class,
];
