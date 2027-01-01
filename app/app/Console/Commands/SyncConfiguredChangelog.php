<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class SyncConfiguredChangelog extends Command
{
    protected $signature = 'changelog:sync-configured';

    protected $description = 'Synchronize release notes only for a configured application release';

    public function handle(): int
    {
        if (config('changelog.current_version') === null) {
            $this->info('Development build: no published release to synchronize.');

            return self::SUCCESS;
        }

        return $this->call('changelog:sync');
    }
}
