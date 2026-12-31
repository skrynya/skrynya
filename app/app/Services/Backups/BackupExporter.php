<?php

namespace App\Services\Backups;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Skrynya\Laravel\BackupRestore\Archive\ZipArchiveBuilder;
use Skrynya\Laravel\BackupRestore\Encryption\EncryptedZipArchive;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\BackupRestore\Manifest\ManifestJson;
use Skrynya\Laravel\BackupRestore\Media\ArchiveMedia;
use ZipArchive;

/** @phpstan-import-type TableExport from BackupTableExporter */
final readonly class BackupExporter
{
    public function __construct(
        private BackupSchema $schema,
        private BackupArchives $archives,
        private BackupTableExporter $tables,
        private ZipArchiveBuilder $zip,
        private ArchiveMedia $media,
        private ManifestJson $manifests,
    ) {}

    /** @return array{name:string,bytes:int} */
    public function create(?string $label, ?string $note, bool $includeMedia, #[\SensitiveParameter] ?string $key = null, ?int $actor = null, bool $locked = false): array
    {
        $encryption = new EncryptedZipArchive($this->zip, $key ?? config('backup_import.archive.encryption_key'));
        $directory = $this->archives->staging();
        try {
            return $this->snapshot(
                fn () => $this->produce($encryption, $directory, $label, $note, $includeMedia, $actor),
                $locked,
            );
        } finally {
            File::deleteDirectory($directory);
        }
    }

    /**
     * @param  Closure(): array{name:string,bytes:int}  $produce
     * @return array{name:string,bytes:int}
     */
    private function snapshot(Closure $produce, bool $locked): array
    {
        if ($locked) {
            return $produce();
        }
        $nested = DB::transactionLevel() > 0;

        return DB::transaction(function () use ($produce, $nested) {
            if (! $nested) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            }

            return $produce();
        });
    }

    /** @return array{name:string,bytes:int} */
    private function produce(EncryptedZipArchive $encryption, string $directory, ?string $label, ?string $note, bool $includeMedia, ?int $actor): array
    {
        $export = $this->tables->export($directory, $includeMedia);
        $schema = json_encode($this->schema->metadata(), JSON_THROW_ON_ERROR);
        $populate = fn (ZipArchive $zip, array $mediaChecksums = []) => $this->populate($zip, $export, $schema, $mediaChecksums, $note, $includeMedia, $actor);
        $archive = $includeMedia
            ? $this->media->build(
                $encryption,
                $directory,
                BackupMediaPaths::sources($export['mediaPaths']),
                $populate,
                config('backup_import.archive.max_media_bytes'),
                config('backup_import.archive.max_media_files'),
            )
            : $encryption->build($directory, $populate);

        return $this->archives->publish($archive, $label);
    }

    /**
     * @param  TableExport  $export
     * @param  array<string, string>  $mediaChecksums
     */
    private function populate(ZipArchive $zip, array $export, string $schema, array $mediaChecksums, ?string $note, bool $includeMedia, ?int $actor): void
    {
        foreach ($export['files'] as $member => $path) {
            if (! $zip->addFile($path, $member)) {
                throw new BackupFailure('storage_unavailable');
            }
        }
        $manifest = BackupManifestData::fromArray([
            'version' => BackupSchema::FORMAT,
            'app_version' => (string) (config('changelog.current_version') ?: 'unknown'),
            'created_at' => now('UTC')->toIso8601String(),
            'created_by' => $actor ? ['id' => $actor] : null,
            'includes_media' => $includeMedia,
            'stats' => $export['stats'],
            'checksums' => [...$export['checksums'], 'schema.json' => hash('sha256', $schema), ...$mediaChecksums],
            'note' => $note,
            'is_encrypted' => true,
        ]);
        if (! $zip->addFromString('schema.json', $schema) || ! $zip->addFromString('manifest.json', $this->manifests->encode($manifest))) {
            throw new BackupFailure('storage_unavailable');
        }
    }
}
