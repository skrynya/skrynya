<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use ZipArchive;

/** Bind IDs before writing relationships; only categories need to be held in hierarchy order. */
final readonly class LegacyImportPlan
{
    /** @param list<array<string,mixed>> $categories */
    private function __construct(
        private LegacyArchive $archive,
        public ZipArchive $zip,
        public LegacyImportMap $map,
        private array $categories,
    ) {}

    public static function build(LegacyArchive $archive, ZipArchive $zip, LegacyImportMap $map): self
    {
        foreach ($archive->rows($zip, 'users') as $row) {
            $map->registerUser($row);
        }
        foreach (array_keys(LegacyArchive::REFERENCES) as $table) {
            foreach ($archive->rows($zip, $table) as $row) {
                $map->reference($table, $row);
            }
        }
        foreach (array_keys(LegacyCatalogDeduplication::SCOPES) as $table) {
            foreach ($archive->rows($zip, $table) as $row) {
                $map->markScopedAttribute($row['custom_attribute_id'] ?? null);
            }
        }

        $plan = new self($archive, $zip, $map, self::orderedCategories($archive->rows($zip, 'categories')));
        foreach (LegacyArchive::ENTITIES as $table) {
            foreach ($plan->rows($table) as $row) {
                $map->allocateEntity($table, $row);
            }
        }

        return $plan;
    }

    /** @return iterable<array-key,array<string,mixed>> */
    public function rows(string $table): iterable
    {
        return $table === 'categories' ? $this->categories : $this->archive->rows($this->zip, $table);
    }

    /**
     * Parent-before-child order is needed to compare category identity without guessing its hierarchy.
     *
     * @param  iterable<array-key,array<string,mixed>>  $rows
     * @return list<array<string,mixed>>
     */
    private static function orderedCategories(iterable $rows): array
    {
        $byId = $children = $queue = [];
        foreach ($rows as $row) {
            $id = LegacyImportMap::id($row['id'] ?? null);
            if (isset($byId[$id])) {
                throw new BackupFailure('legacy_reference');
            }
            $byId[$id] = $row;
            if (isset($row['parent_id'])) {
                $children[LegacyImportMap::id($row['parent_id'])][] = $id;
            } else {
                $queue[] = $id;
            }
        }
        $ordered = [];
        for ($i = 0; $i < count($queue); $i++) {
            $id = $queue[$i];
            $ordered[] = $byId[$id];
            foreach ($children[$id] ?? [] as $child) {
                $queue[] = $child;
            }
        }
        if (count($ordered) !== count($byId)) {
            throw new BackupFailure('legacy_reference');
        }

        return $ordered;
    }
}
