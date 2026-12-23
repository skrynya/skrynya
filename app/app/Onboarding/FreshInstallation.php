<?php

namespace App\Onboarding;

use Illuminate\Database\Connection;
use Skrynya\Laravel\Onboarding\Contracts\InstallationEligibility;

final class FreshInstallation implements InstallationEligibility
{
    public function canInitialize(Connection $connection): bool
    {
        return ! $connection->table('users')->useWritePdo()->exists()
            && ! $connection->table('organizations')->useWritePdo()->exists();
    }
}
