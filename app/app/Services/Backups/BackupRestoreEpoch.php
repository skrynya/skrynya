<?php

namespace App\Services\Backups;

use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BackupRestoreEpoch
{
    public const string TABLE = 'backup_restore_state';

    public const string SESSION_KEY = 'backup_restore_epoch';

    public static function current(): ?string
    {
        // Never cache this value: a committed restore must invalidate sessions immediately.
        return DB::table(self::TABLE)->where('id', 1)->value('epoch');
    }

    public static function matches(Session $session): bool
    {
        $epoch = self::current();

        return $epoch === null || $session->get(self::SESSION_KEY) === $epoch;
    }

    public static function rotate(): void
    {
        DB::table(self::TABLE)->updateOrInsert(['id' => 1], ['epoch' => (string) Str::uuid()]);
    }

    public function recordLogin(Login $event): void
    {
        if ($event->guard === 'web' && request()->hasSession()) {
            request()->session()->put(self::SESSION_KEY, self::current());
        }
    }
}
