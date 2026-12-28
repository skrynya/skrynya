<?php

namespace App\Services\Backups;

use Closure;
use Illuminate\Support\Facades\Cache;

final class BackupOperationLock
{
    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function run(Closure $work): mixed
    {
        $lock = Cache::lock('skrynya.backup-operation', 1860);
        if (! $lock->get()) {
            throw new BackupFailure('busy');
        }
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }
}
