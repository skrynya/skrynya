<?php

namespace App\Services\Backups;

use App\Services\Backups\Legacy\LegacyArchive;
use Closure;
use Skrynya\Laravel\BackupRestore\Archive\ZipArchiveBuilder;
use Skrynya\Laravel\BackupRestore\Encryption\EncryptedZipArchive;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Throwable;
use ZipArchive;

final readonly class BackupReader
{
    public function __construct(
        private ZipArchiveBuilder $builder,
        private BackupArchiveMembers $members,
        private NativeBackupValidator $native,
        private LegacyArchive $legacy,
        private BackupTableReader $tables,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(ZipArchive, BackupManifestData): T  $consume
     * @return T
     */
    public function open(string $path, #[\SensitiveParameter] ?string $key, Closure $consume): mixed
    {
        $secret = $key ?? config('backup_import.archive.encryption_key');
        if (! is_string($secret) || trim($secret) === '') {
            throw new BackupFailure('key_missing');
        }
        $encryption = new EncryptedZipArchive($this->builder, $secret);
        try {
            return $encryption->withArchive($path, function (ZipArchive $zip) use ($consume) {
                $manifest = $this->preflight($zip);

                return $consume($zip, $manifest);
            });
        } catch (BackupFailure $failure) {
            throw $failure;
        } catch (Throwable $failure) {
            // Do not expose library errors or encryption input.
            throw new BackupFailure('invalid_archive');
        }
    }

    public function preflight(ZipArchive $zip): BackupManifestData
    {
        $names = $this->members->names($zip);
        $manifest = BackupManifestData::fromArray(json_decode(
            $this->members->readSmall($zip, 'manifest.json', 4194304),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));

        return in_array($manifest->version, LegacyArchive::VERSIONS, true)
            ? $this->legacy->validate($zip, $manifest, $names)
            : $this->native->validate($zip, $manifest, $names);
    }

    /**
     * @param  list<string>  $columns
     * @return \Generator<int,array<string,mixed>>
     */
    public function rows(ZipArchive $zip, string $table, array $columns): \Generator
    {
        return $this->tables->rows($zip, $table, $columns);
    }
}
