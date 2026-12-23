<?php

namespace App\Onboarding;

use Illuminate\Container\Attributes\Scoped;

// Identity of the account created by the current installation request.
#[Scoped]
final class InstallationAccount
{
    public ?int $userId = null;
}
