<?php

namespace App\Onboarding;

use Illuminate\Container\Attributes\Scoped;

// Identity of the account created by the current installation request.
#[Scoped]
final class InstallationAccount
{
    private ?int $userId = null;

    public function remember(int $userId): void
    {
        $this->userId = $userId;
    }

    public function id(): ?int
    {
        return $this->userId;
    }

    public function clear(): void
    {
        $this->userId = null;
    }
}
