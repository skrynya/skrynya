<?php

namespace App\Services\Backups;

use App\Models\User;
use App\Services\Backups\Legacy\LegacyArchive;
use App\Services\Backups\Legacy\LegacyMedia;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;
use ZipArchive;

final readonly class BackupRestoreWorkflow
{
    public function __construct(
        private BackupArchives $archives,
        private BackupReader $reader,
        private LegacyMedia $legacyMedia,
        private BackupTasks $tasks,
    ) {}

    /**
     * @param  Closure(): ?Organization  $currentOrganization
     * @return array<string,mixed>
     */
    public function inspect(
        User $user,
        Closure $currentOrganization,
        ?UploadedFile $file,
        ?string $filename,
        #[\SensitiveParameter] ?string $key,
    ): array {
        $upload = $file !== null;
        $name = null;
        try {
            $name = $file !== null ? $this->archives->stage($file) : ($filename ?? throw new BackupFailure('archive_missing'));
            $hash = $this->archives->hash($name, $upload);
            $organization = $currentOrganization();
            $preview = $this->reader->open(
                $this->archives->path($name, $upload),
                $key,
                fn (ZipArchive $zip, BackupManifestData $manifest) => $this->preview($zip, $manifest, $organization),
            );
            if ($preview['legacy'] && $organization === null) {
                throw new BackupFailure('legacy_organization_required');
            }
            if (! hash_equals($hash, $this->archives->hash($name, $upload))) {
                throw new BackupFailure('invalid_archive');
            }
            $token = Crypt::encryptString(json_encode([
                'actor' => (string) $user->id,
                'filename' => $name,
                'upload' => $upload,
                'sha256' => $hash,
                'organization_id' => $preview['legacy'] ? $organization->id : null,
                'legacy' => $preview['legacy'],
                'origins' => $preview['remote_media_origins'],
                'expires' => now()->addMinutes(30)->timestamp,
            ], JSON_THROW_ON_ERROR));

            return ['preview' => $preview, 'token' => $token];
        } catch (Throwable $error) {
            if ($upload && $name !== null) {
                $this->archives->delete($name, true);
            }
            throw ValidationException::withMessages(['file' => $error instanceof BackupFailure ? $error->localized() : __('backup.errors.invalid_archive')]);
        }
    }

    /** @return array<string,mixed> */
    private function preview(ZipArchive $zip, BackupManifestData $manifest, ?Organization $organization): array
    {
        $legacy = in_array($manifest->version, LegacyArchive::VERSIONS, true);

        return [
            'version' => $manifest->version,
            'app_version' => $manifest->appVersion,
            'created_at' => $manifest->createdAt,
            'includes_media' => $manifest->includesMedia,
            'legacy' => $legacy,
            'legacy_organization' => $organization?->name,
            'remote_media_origins' => $legacy ? $this->legacyMedia->origins($zip) : [],
            'private_photos' => $manifest->stats['directory_photos_included'] ?? 0,
            'stats' => $manifest->stats,
            'note' => $manifest->note,
        ];
    }

    /**
     * @param  Closure(): ?Organization  $currentOrganization
     * @param  array<string,mixed>  $data
     */
    public function restore(User $user, Closure $currentOrganization, #[\SensitiveParameter] array $data): TaskRun
    {
        try {
            $token = json_decode(Crypt::decryptString($data['token']), true, flags: JSON_THROW_ON_ERROR);
            if ($token['actor'] !== (string) $user->id || $token['expires'] < now()->timestamp
                || ! hash_equals($token['sha256'], $this->archives->hash($token['filename'], $token['upload']))) {
                throw new BackupFailure('expired');
            }
        } catch (Throwable) {
            throw ValidationException::withMessages(['token' => __('backup.errors.expired')]);
        }
        $organizationId = $token['organization_id'] ?? null;
        if (($token['legacy'] ?? false) && ($organizationId === null || $currentOrganization()?->id !== $organizationId)) {
            throw ValidationException::withMessages(['token' => __('backup.errors.legacy_organization_required')]);
        }
        $origin = $data['remote_media_origin'] ?? null;
        if ($origin !== null && (! ($token['legacy'] ?? false) || ! $data['restore_media'] || ! in_array($origin, $token['origins'] ?? [], true))) {
            throw ValidationException::withMessages(['remote_media_origin' => __('backup.errors.invalid_archive')]);
        }
        $nonce = 'backup-restore-token:'.hash('sha256', $data['token']);
        if (! Cache::add($nonce, true, 1800)) {
            throw ValidationException::withMessages(['token' => __('backup.errors.expired')]);
        }
        try {
            return $this->tasks->dispatch('backups.restore', [
                'filename' => $token['filename'], 'upload' => $token['upload'], 'sha256' => $token['sha256'],
                'encryption_key' => $data['encryption_key'] ?? null, 'restore_media' => $data['restore_media'], 'organization_id' => $organizationId, 'remote_media_origin' => $origin,
            ], $user);
        } catch (Throwable $error) {
            Cache::forget($nonce);
            throw $error;
        }
    }
}
