<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumToken;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

final class PersonalAccessToken extends SanctumToken
{
    use HasShortflakeId;

    protected $table = 'personal_access_tokens';
}
