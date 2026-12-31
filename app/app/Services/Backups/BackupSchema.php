<?php

namespace App\Services\Backups;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\BackupRestore\Datasets\DatasetRegistry;

final readonly class BackupSchema
{
    public const FORMAT = '4.0.0';

    private const LAYOUT_COLUMNS = ['item_container_id', 'item_room_id', 'equipment_id'];

    private const ROOM_LAYOUT_COLUMNS = ['item_room_id', 'equipment_id'];

    public const SELF_LINKS = ['categories' => 'parent_id', 'containers' => 'parent_container_id'];

    public const INVALIDATED = ['passkeys', 'personal_access_tokens', 'password_reset_tokens', 'sessions'];

    public function __construct(private DatasetRegistry $registry) {}

    /** @return list<string> */
    public function tables(): array
    {
        return $this->registry->tables();
    }

    /**
     * @param  list<string>  $omittedLayoutColumns
     * @return list<string>
     */
    public function columns(string $table, array $omittedLayoutColumns = []): array
    {
        $columns = Schema::getColumnListing($table);

        return $table === 'layout_positions' ? array_values(array_diff($columns, $omittedLayoutColumns)) : $columns;
    }

    /**
     * @param  list<string>  $omittedLayoutColumns
     * @return array<string,mixed>
     */
    public function metadata(array $omittedLayoutColumns = []): array
    {
        $schema = [];
        foreach ($this->tables() as $table) {
            $columns = Schema::getColumns($table);
            if ($table === 'layout_positions') {
                $columns = array_values(array_filter($columns, fn ($column) => ! in_array($column['name'], $omittedLayoutColumns, true)));
            }
            $schema[$table] = array_map(fn ($column) => [
                'name' => $column['name'], 'type' => $column['type'], 'nullable' => $column['nullable'],
            ], $columns);
        }

        return ['application' => 'skrynya', 'version' => self::FORMAT,
            'schema' => hash('sha256', json_encode($schema, JSON_THROW_ON_ERROR)),
            // Ciphertext in DB settings, MFA and directory photos requires the original APP_KEY.
            'key_binding' => hash_hmac('sha256', 'skrynya-backup-key-binding', (string) config('app.key'))];
    }

    /** @return list<string>|null Exact previously supported layouts, never arbitrary missing columns. */
    public function layoutOmissions(string $fingerprint): ?array
    {
        foreach ([[], self::ROOM_LAYOUT_COLUMNS, self::LAYOUT_COLUMNS] as $omitted) {
            if (hash_equals($this->metadata($omitted)['schema'], $fingerprint)) {
                return $omitted;
            }
        }

        return null;
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    public function normalized(string $table, array $row): array
    {
        return $this->registry->redact($table, $row);
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string,mixed>  $row
     */
    public function validateRow(array $columns, array $row): void
    {
        if (count($columns) !== count($row) || array_diff($columns, array_keys($row)) !== []) {
            throw new BackupFailure('schema_mismatch');
        }
        foreach ($row as $value) {
            // Database JSON is encoded as its original text, not as untrusted nested PHP expressions.
            if (! is_scalar($value) && $value !== null) {
                throw new BackupFailure('invalid_archive');
            }
        }
    }

    /** Lock all writable datasets in a stable order inside the restore transaction. */
    public function lock(): void
    {
        $tables = array_values(array_unique([...$this->tables(), ...self::INVALIDATED, BackupRestoreEpoch::TABLE]));
        sort($tables);
        DB::statement("SET LOCAL lock_timeout = '15s'");
        // Registry is trusted configuration, never archive input, and the package validates identifiers.
        DB::statement('LOCK TABLE '.implode(', ', array_map(fn ($table) => DB::connection()->getQueryGrammar()->wrapTable($table), $tables)).' IN ACCESS EXCLUSIVE MODE');
    }

    public function validateTrees(): void
    {
        foreach (self::SELF_LINKS as $table => $parent) {
            $q = DB::table($table);
            // Acyclic trees must be reachable from their roots. UNION handles malformed cycles.
            $count = DB::selectOne("WITH RECURSIVE rooted(id) AS (SELECT id FROM {$table} WHERE {$parent} IS NULL UNION SELECT t.id FROM {$table} t JOIN rooted r ON t.{$parent} = r.id) SELECT count(*) AS aggregate FROM rooted");
            if ((int) $count->aggregate !== $q->count()) {
                throw new BackupFailure('invalid_archive');
            }
        }
    }
}
