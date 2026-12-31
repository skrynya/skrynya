<?php

namespace App\Services\Backups;

use App\Authorization\PermissionNames;
use App\Models\User;
use App\Services\Backups\Legacy\LegacyArchive;
use App\Services\Backups\Legacy\LegacyBackupImporter;
use App\Services\Backups\Legacy\LegacyMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use ZipArchive;

final readonly class BackupRestorer
{
    public function __construct(
        private BackupSchema $schema,
        private BackupReader $reader,
        private BackupExporter $exporter,
        private BackupArchives $archives,
        private BackupDatabaseRestorer $database,
    ) {}

    /** @return array<string,mixed> */
    public function restore(string $path, #[\SensitiveParameter] ?string $key, int $actorId, bool $restoreMedia, ?int $organizationId = null, ?string $remoteMediaOrigin = null): array
    {
        $directory = $this->archives->staging();
        $legacyMedia = app(LegacyMedia::class);
        $media = app(BackupMediaRestorer::class);
        $committed = false;
        try {
            $result = $this->reader->open($path, $key, fn (ZipArchive $zip, BackupManifestData $manifest) => $this->restoreValidated(
                $zip, $manifest, $key, $actorId, $restoreMedia, $organizationId, $remoteMediaOrigin, $directory, $legacyMedia, $media,
            ));
            $committed = true;

            return $result;
        } finally {
            if (! $committed) {
                $legacyMedia->rollback();
                $media->rollback();
            }
            File::deleteDirectory($directory);
        }
    }

    /** @return array<array-key,mixed> */
    private function restoreValidated(
        ZipArchive $zip,
        BackupManifestData $manifest,
        #[\SensitiveParameter] ?string $key,
        int $actorId,
        bool $restoreMedia,
        ?int $organizationId,
        ?string $remoteMediaOrigin,
        string $directory,
        LegacyMedia $legacyMedia,
        BackupMediaRestorer $media,
    ): array {
        $legacy = in_array($manifest->version, LegacyArchive::VERSIONS, true);
        if ($legacy) {
            $this->legacyTarget($actorId, $organizationId);
            // Remote downloads must finish before the database is locked.
            if ($restoreMedia && $remoteMediaOrigin !== null) {
                $legacyMedia->prepareRemote($zip, $manifest, $remoteMediaOrigin, $directory);
            }
        }

        // The reader has validated the entire archive before any database write.
        return DB::transaction(fn () => $this->apply(
            $zip, $manifest, $key, $actorId, $restoreMedia, $organizationId, $directory, $legacy, $legacyMedia, $media,
        ));
    }

    /** @return array<array-key,mixed> */
    private function apply(
        ZipArchive $zip,
        BackupManifestData $manifest,
        #[\SensitiveParameter] ?string $key,
        int $actorId,
        bool $restoreMedia,
        ?int $organizationId,
        string $directory,
        bool $legacy,
        LegacyMedia $legacyMedia,
        BackupMediaRestorer $media,
    ): array {
        $this->schema->lock();
        $actor = User::query()->find($actorId);
        if (! $actor || ! $actor->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, PermissionNames::BACKUPS_RESTORE)) {
            throw new BackupFailure('permission_denied');
        }
        $target = $legacy ? $this->legacyTarget($actorId, $organizationId) : null;
        // The safety snapshot includes the current DB and all referenced local media.
        $snapshot = $this->exporter->create('before-restore', null, true, $key, $actorId, locked: true);
        if ($target !== null) {
            return ['snapshot' => $snapshot['name'], ...app(LegacyBackupImporter::class)->import($zip, $manifest, $target, $restoreMedia, $legacyMedia)];
        }

        $this->database->restore($zip, $actor);
        $mediaCount = $restoreMedia && $manifest->includesMedia
            ? $media->restore($zip, $manifest, $directory)
            : 0;

        return ['snapshot' => $snapshot['name'], 'media_count' => $mediaCount];
    }

    private function legacyTarget(int $actorId, ?int $organizationId): int
    {
        $actor = User::query()->find($actorId);
        if ($organizationId === null || ! $actor || ! $actor->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, PermissionNames::BACKUPS_RESTORE)
            || ! $actor->organizations()->whereKey($organizationId)->exists()) {
            throw new BackupFailure('legacy_organization_required');
        }

        return $organizationId;
    }
}
