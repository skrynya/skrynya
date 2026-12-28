<?php

namespace App\Services\Backups;

use Skrynya\Laravel\BackupRestore\Json\JsonObjectStream;
use ZipArchive;

final readonly class BackupTableReader
{
    public function __construct(private BackupSchema $schema) {}

    /**
     * @param  list<string>  $columns
     * @return \Generator<int,array<string,mixed>>
     */
    public function rows(ZipArchive $zip, string $table, array $columns): \Generator
    {
        $member = 'data/'.$table.'.json';
        $stat = $zip->statName($member);
        if ($stat === false || $stat['size'] > config('backup_import.archive.max_table_bytes')) {
            throw new BackupFailure('size_limit');
        }
        $stream = $zip->getStream($member);
        if (! is_resource($stream)) {
            throw new BackupFailure('invalid_archive');
        }
        try {
            foreach (JsonObjectStream::rows($stream, $stat['size'], config('backup_import.archive.max_table_bytes'), config('backup_import.archive.max_row_bytes'), distinctKeys: array_fill_keys($columns, true)) as $row) {
                $this->schema->validateRow($columns, $row);
                yield $this->schema->normalized($table, $row);
            }
        } finally {
            fclose($stream);
        }
    }
}
