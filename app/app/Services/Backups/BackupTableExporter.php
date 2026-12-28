<?php

namespace App\Services\Backups;

use Generator;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\BackupRestore\Json\JsonTableWriter;

/**
 * @phpstan-type TableExport array{
 *     files: array<string, string>,
 *     stats: array<string, int>,
 *     checksums: array<string, string>,
 *     mediaPaths: list<string>
 * }
 */
final readonly class BackupTableExporter
{
    public function __construct(private BackupSchema $schema, private JsonTableWriter $writer) {}

    /** @return TableExport */
    public function export(string $directory, bool $includeMedia): array
    {
        $paths = $stats = $checksums = $files = [];
        foreach ($this->schema->tables() as $table) {
            $path = $directory.'/'.$table.'.json';
            $summary = $this->writeTable($table, $path, $includeMedia, $paths);
            $member = 'data/'.$table.'.json';
            $files[$member] = $path;
            $stats[$table] = $summary['row_count'];
            $checksums[$member] = $summary['sha256'];
        }

        return [
            'files' => $files,
            'stats' => $stats,
            'checksums' => $checksums,
            'mediaPaths' => array_values($paths),
        ];
    }

    /**
     * @param  array<array-key, string>  $paths
     * @return array{row_count:int,sha256:string}
     */
    private function writeTable(string $table, string $path, bool $includeMedia, array &$paths): array
    {
        $stream = fopen($path, 'wb');
        if ($stream === false) {
            throw new BackupFailure('storage_unavailable');
        }
        try {
            $summary = $this->writer->write($stream, $this->rows($table, $includeMedia, $paths));
        } finally {
            fclose($stream);
        }
        if (filesize($path) > config('backup_import.archive.max_table_bytes')) {
            throw new BackupFailure('size_limit');
        }

        return $summary;
    }

    /**
     * @param  array<array-key, string>  $paths
     * @return Generator<int, array<string, mixed>>
     */
    private function rows(string $table, bool $includeMedia, array &$paths): Generator
    {
        foreach (DB::table($table)->cursor() as $record) {
            $row = $this->schema->normalized($table, (array) $record);
            foreach ($includeMedia ? BackupMediaPaths::fromRow($table, $row) : [] as $path) {
                $paths[$path] = $path;
            }
            yield $row;
        }
    }
}
