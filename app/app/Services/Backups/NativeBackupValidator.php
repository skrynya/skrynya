<?php

namespace App\Services\Backups;

use Skrynya\Laravel\BackupRestore\Archive\ZipInspection;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use ZipArchive;

final readonly class NativeBackupValidator
{
    public function __construct(
        private BackupSchema $schema,
        private BackupArchiveMembers $members,
        private BackupTableReader $rows,
        private ZipInspection $inspection,
    ) {}

    /** @param list<string> $names */
    public function validate(ZipArchive $zip, BackupManifestData $manifest, array $names): BackupManifestData
    {
        $tables = $this->schema->tables();
        $required = $this->validateManifest($manifest, $names, $tables);
        $omittedLayoutColumns = $this->validateSchema($zip, $manifest);
        $allowedMedia = [];
        foreach ($tables as $table) {
            $allowedMedia += $this->validateTable($zip, $manifest, $table, $omittedLayoutColumns);
        }
        $this->validateMedia($zip, $manifest, $required, array_keys($allowedMedia));

        return $manifest;
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function validateManifest(BackupManifestData $manifest, array $names, array $tables): array
    {
        if ($manifest->version !== BackupSchema::FORMAT || $manifest->isEncrypted !== true || $manifest->includesMedia === null) {
            throw new BackupFailure('version_mismatch');
        }
        if (array_diff($tables, array_keys($manifest->stats)) !== [] || array_diff(array_keys($manifest->stats), $tables) !== []) {
            throw new BackupFailure('schema_mismatch');
        }
        $required = [...array_map(fn ($table) => 'data/'.$table.'.json', $tables), 'schema.json'];
        if (array_diff($required, array_keys($manifest->checksums)) !== [] || array_diff($names, ['manifest.json', ...array_keys($manifest->checksums)]) !== []
            || array_diff(array_keys($manifest->checksums), $names) !== []) {
            throw new BackupFailure('invalid_archive');
        }

        return $required;
    }

    /** @return list<string> */
    private function validateSchema(ZipArchive $zip, BackupManifestData $manifest): array
    {
        $schema = $this->members->readSmall($zip, 'schema.json', 16384);
        if (! hash_equals($manifest->checksums['schema.json'], hash('sha256', $schema))) {
            throw new BackupFailure('invalid_archive');
        }
        $metadata = json_decode($schema, true, flags: JSON_THROW_ON_ERROR);
        $current = $this->schema->metadata();
        if (($metadata['application'] ?? null) !== $current['application'] || ($metadata['version'] ?? null) !== $current['version']) {
            throw new BackupFailure('schema_mismatch');
        }
        $fingerprint = (string) ($metadata['schema'] ?? '');
        $omittedLayoutColumns = hash_equals($current['schema'], $fingerprint) ? [] : $this->schema->layoutOmissions($fingerprint);
        if ($omittedLayoutColumns === null) {
            throw new BackupFailure('schema_mismatch');
        }
        if (! hash_equals($current['key_binding'], (string) ($metadata['key_binding'] ?? ''))) {
            throw new BackupFailure('app_key_mismatch');
        }

        return $omittedLayoutColumns;
    }

    /**
     * @param  list<string>  $omittedLayoutColumns
     * @return array<string, true>
     */
    private function validateTable(ZipArchive $zip, BackupManifestData $manifest, string $table, array $omittedLayoutColumns): array
    {
        $member = 'data/'.$table.'.json';
        if (! $this->inspection->sha256Matches($zip, $member, $manifest->checksums[$member], config('backup_import.archive.max_table_bytes'))) {
            throw new BackupFailure('invalid_archive');
        }
        $count = 0;
        $allowedMedia = [];
        $columns = $this->schema->columns($table, $omittedLayoutColumns);
        foreach ($this->rows->rows($zip, $table, $columns) as $row) {
            $count++;
            foreach ($manifest->includesMedia ? BackupMediaPaths::fromRow($table, $row) : [] as $path) {
                $allowedMedia['media/'.$path] = true;
            }
        }
        if ($count !== $manifest->stats[$table]) {
            throw new BackupFailure('invalid_archive');
        }

        return $allowedMedia;
    }

    /**
     * @param  list<string>  $required
     * @param  list<string>  $allowedMedia
     */
    private function validateMedia(ZipArchive $zip, BackupManifestData $manifest, array $required, array $allowedMedia): void
    {
        $actualMedia = array_diff(array_keys($manifest->checksums), $required);
        if (array_diff($actualMedia, $allowedMedia) !== [] || array_diff($allowedMedia, $actualMedia) !== []) {
            throw new BackupFailure('invalid_archive');
        }
        $mediaBytes = 0;
        foreach ($actualMedia as $name) {
            $stat = $zip->statName($name);
            if ($stat === false) {
                throw new BackupFailure('invalid_archive');
            }
            $bytes = $stat['size'];
            $mediaBytes += $bytes;
            if ($bytes > 1048576 || $mediaBytes > config('backup_import.archive.max_media_bytes') || ! $this->inspection->sha256Matches($zip, $name, $manifest->checksums[$name], 1048576)) {
                throw new BackupFailure('invalid_archive');
            }
        }
    }
}
