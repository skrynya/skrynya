<?php

namespace App\Models;

use App\Forms\Attributes\DeleteConfirmation;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

#[DeleteConfirmation(titleKey: 'mobile_tokens.revoke_title', descriptionKey: 'mobile_tokens.revoke_confirm', icon: 'smartphone', confirmLabelKey: 'mobile_tokens.revoke')]
final class PersonalAccessToken extends SanctumToken
{
    use HasShortflakeId;

    protected $table = 'personal_access_tokens';
}
