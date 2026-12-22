<?php

namespace App\Providers;

use App\Models\Passkey;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Passkeys;

class PasskeyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Passkeys::usePasskeyModel(Passkey::class);
    }
}
