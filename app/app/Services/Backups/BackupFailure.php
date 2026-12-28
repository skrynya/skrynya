<?php

namespace App\Services\Backups;

use RuntimeException;

final class BackupFailure extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Backup operation failed.');
    }

    public function localized(): string
    {
        return __('backup.errors.'.$this->reason);
    }
}
