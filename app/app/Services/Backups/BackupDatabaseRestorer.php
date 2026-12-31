<?php

namespace App\Services\Backups;

use App\Authorization\PermissionNames;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

/** Native dataset replacement; the caller owns the locked restore transaction. */
final readonly class BackupDatabaseRestorer
{
    private const BATCH_SIZE = 100;

    private const CREDENTIALS = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'];

    public function __construct(private BackupSchema $schema, private BackupTableReader $reader) {}

    public function restore(ZipArchive $zip, User $actor): void
    {
        // Reader preflight has verified the metadata hash before entering the transaction.
        $metadata = json_decode((string) $zip->getFromName('schema.json'), true, flags: JSON_THROW_ON_ERROR);
        $omittedLayoutColumns = $this->schema->layoutOmissions((string) ($metadata['schema'] ?? ''));
        if ($omittedLayoutColumns === null) {
            throw new BackupFailure('schema_mismatch');
        }
        $this->clearDatasets();
        foreach ($this->schema->tables() as $table) {
            $this->restoreTable($zip, $table, $actor, $omittedLayoutColumns);
        }
        $this->schema->validateTrees();
        $this->verifyActor($actor);
        $this->invalidateRevisions();
    }

    private function clearDatasets(): void
    {
        // No arbitrary SQL enters this path; table identities come only from the registry.
        foreach (BackupSchema::INVALIDATED as $table) {
            DB::table($table)->delete();
        }
        foreach (array_reverse($this->schema->tables()) as $table) {
            if ($table !== 'borrowed_media_objects') {
                DB::table($table)->delete();
            }
        }
    }

    /** @param list<string> $omittedLayoutColumns */
    private function restoreTable(ZipArchive $zip, string $table, User $actor, array $omittedLayoutColumns): void
    {
        $columns = $this->schema->columns($table, $omittedLayoutColumns);
        $batch = [];
        foreach ($this->reader->rows($zip, $table, $columns) as $row) {
            $batch[] = $this->prepareRow($table, $row, $actor);
            if (count($batch) === self::BATCH_SIZE) {
                $this->insert($table, $batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            $this->insert($table, $batch);
        }
        $this->restoreLinks($zip, $table, $columns);
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    private function prepareRow(string $table, array $row, User $actor): array
    {
        if (isset(BackupSchema::SELF_LINKS[$table])) {
            $row[BackupSchema::SELF_LINKS[$table]] = null;
        }
        if ($table === 'users') {
            $row['remember_token'] = null;
        }

        // Preserve the restoring user's current credentials; never reset their MFA.
        if ($table === 'users' && (string) $row['id'] === (string) $actor->id && $row['email'] === $actor->email) {
            foreach (self::CREDENTIALS as $field) {
                $row[$field] = $actor->getRawOriginal($field);
            }
        }

        return $row;
    }

    /** @param list<string> $columns */
    private function restoreLinks(ZipArchive $zip, string $table, array $columns): void
    {
        $field = BackupSchema::SELF_LINKS[$table] ?? null;
        if ($field === null) {
            return;
        }
        foreach ($this->reader->rows($zip, $table, $columns) as $row) {
            if ($row[$field] !== null) {
                DB::table($table)->where('id', $row['id'])->update([$field => $row[$field]]);
            }
        }
    }

    /** @param list<array<string,mixed>> $rows */
    private function insert(string $table, array $rows): void
    {
        // Preserve existing protections for borrowed external files when restoring an older backup.
        if ($table === 'borrowed_media_objects') {
            DB::table($table)->insertOrIgnore($rows);
        } else {
            DB::table($table)->insert($rows);
        }
    }

    private function verifyActor(User $actor): void
    {
        $restored = User::query()->find($actor->id);
        if (! $restored || $restored->email !== $actor->email || ! $restored->hasVerifiedEmail() || ! $restored->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, PermissionNames::BACKUPS_RESTORE)) {
            throw new BackupFailure('actor_missing');
        }
    }

    private function invalidateRevisions(): void
    {
        DB::table('layout_epochs')->updateOrInsert(['id' => 1], ['epoch' => (string) Str::uuid()]);
        DB::table('vehicle_stock_revisions')->update(['revision' => DB::raw("replace(gen_random_uuid()::text, '-', '')")]);
        DB::table('directory_photos')->update(['revision' => DB::raw('gen_random_uuid()::text')]);
        BackupRestoreEpoch::rotate();
    }
}
