<?php

namespace App\Services\Backups;

use Skrynya\Laravel\BackupRestore\Archive\ZipInspection;
use ZipArchive;

final readonly class BackupArchiveMembers
{
    public function __construct(private BackupSchema $schema, private ZipInspection $inspection) {}

    /** @return list<string> */
    public function names(ZipArchive $zip): array
    {
        if ($zip->numFiles > count($this->schema->tables()) + (int) config('backup_import.archive.max_media_files') + 2 || $this->inspection->hasDuplicateNames($zip)) {
            throw new BackupFailure('invalid_archive');
        }
        $size = 0;
        $names = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            $name = $entry['name'] ?? null;
            $bytes = $entry['size'] ?? null;
            if (! is_string($name) || ! is_int($bytes) || $bytes < 0) {
                throw new BackupFailure('invalid_archive');
            }
            if ($bytes > (int) config('backup_import.archive.max_expanded_bytes') - $size) {
                throw new BackupFailure('size_limit');
            }
            $size += $bytes;
            $names[] = $name;
        }

        return $names;
    }

    public function readSmall(ZipArchive $zip, string $name, int $limit): string
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            throw new BackupFailure('invalid_archive');
        }

        return $this->inspection->readExact($zip, $stat['index'], $stat['size'], $limit);
    }
}
