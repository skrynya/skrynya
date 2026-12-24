<?php

namespace App\Models;

use App\Forms\Attributes\DeleteConfirmation;
use Laravel\Passkeys\Passkey as BasePasskey;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

#[DeleteConfirmation(
    titleKey: 'security.remove_passkey_title',
    descriptionKey: 'security.remove_passkey_confirm',
    icon: 'key-round',
    confirmLabelKey: 'security.remove_passkey_button',
    cancelLabelKey: 'security.cancel',
)]
class Passkey extends BasePasskey
{
    use HasShortflakeId;
}
