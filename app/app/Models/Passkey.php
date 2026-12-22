<?php

namespace App\Models;

use Laravel\Passkeys\Passkey as BasePasskey;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

class Passkey extends BasePasskey
{
    use HasShortflakeId;
}
