<?php

namespace App\Services\Backups;

use App\Authorization\PermissionNames;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class BackupRequest
{
    public static function authorize(Request $request, string $permission = 'view'): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, Permissions::name('backups', $permission, PermissionScope::Global)), 403);

        return $user;
    }

    /** @return array<string,mixed> */
    public static function create(Request $request): array
    {
        return self::requireKey($request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:1000'],
            'include_media' => ['required', 'boolean'],
            'encryption_key' => ['nullable', 'string', 'min:12', 'max:1024'],
        ]));
    }

    /** @return array<string,mixed> */
    public static function inspect(Request $request, bool $api = false): array
    {
        return self::requireKey($request->validate([
            'filename' => ['required_without:file', 'missing_with:file', 'nullable', 'string', 'max:200'],
            'file' => ['required_without:filename', 'missing_with:filename', 'nullable', 'file', 'max:524288'],
            'encryption_key' => ['nullable', 'string', 'max:1024'],
            ...($api ? ['organization_id' => ['nullable', new ShortflakeId]] : []),
        ]));
    }

    /** @return array<string,mixed> */
    public static function restore(Request $request, bool $api = false): array
    {
        return self::requireKey($request->validate([
            'token' => ['required', 'string', 'max:8192'],
            'password' => ['required', 'string', $api ? 'current_password:sanctum' : 'current_password:web'],
            'confirm' => ['accepted'],
            'encryption_key' => ['nullable', 'string', 'max:1024'],
            'restore_media' => ['required', 'boolean'],
            'remote_media_origin' => ['nullable', 'string', 'max:255'],
            ...($api ? ['organization_id' => ['nullable', new ShortflakeId]] : []),
        ]));
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<array-key,mixed>
     */
    private static function requireKey(#[\SensitiveParameter] array $data): array
    {
        if (! filled($data['encryption_key'] ?? config('backup_import.archive.encryption_key'))) {
            throw ValidationException::withMessages(['encryption_key' => __('backup.errors.key_missing')]);
        }

        return $data;
    }
}
