<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Skrynya\Laravel\Shortflake\Shortflake;

/** Resolve legacy relations only after every entity has been imported. */
final readonly class LegacyRelationImporter
{
    private const array DEDUPLICATED_PIVOTS = [
        'brand_category' => ['brand_id', 'category_id'],
        'category_custom_attribute' => ['category_id', 'custom_attribute_id'],
        'tag_custom_attribute' => ['tag_id', 'custom_attribute_id'],
        'item_type_custom_attribute' => ['item_type_id', 'custom_attribute_id'],
        'item_category_pivot' => ['item_id', 'category_id'],
        'item_tag_pivot' => ['item_id', 'tag_id'],
    ];

    private const array LAYOUT_OBJECTS = [
        'container' => 'containers',
        'item_shelf' => 'item_shelf',
        'item_equipment' => 'item_equipment',
    ];

    public function __construct(private Shortflake $shortflake) {}

    public function import(LegacyImportPlan $plan): void
    {
        foreach (LegacyArchive::PIVOTS as $table) {
            foreach ($plan->rows($table) as $row) {
                $this->pivot($table, $row, $plan->map);
            }
        }
        foreach ($plan->rows('container_person_ownerships') as $row) {
            $this->ownership($row, $plan->map);
        }
        foreach ($plan->rows('layout_positions') as $row) {
            $this->layout($row, $plan->map);
        }
    }

    /** @param array<string,mixed> $row */
    private function pivot(string $table, array $row, LegacyImportMap $map): void
    {
        $org = $this->selectPivotSource($row, $map);
        $id = $map->allocate($table, $row, $org);
        $row = LegacyRows::normalize($table, $row, $map, $org, $id);

        if (isset(LegacyCatalogDeduplication::SCOPES[$table]) && $map->globalAttribute($row['custom_attribute_id'])) {
            return;
        }
        $keys = self::DEDUPLICATED_PIVOTS[$table] ?? [];
        if ($keys !== [] && DB::table($table)->where('organization_id', $org)->where(Arr::only($row, $keys))->exists()) {
            return;
        }
        DB::table($table)->insert(LegacyRows::columns($table, $row));
    }

    /** @param array<string,mixed> $row */
    private function selectPivotSource(array $row, LegacyImportMap $map): int
    {
        $org = null;
        $source = null;
        foreach (LegacyImportMap::FOREIGN as $key => $table) {
            if (! isset($row[$key])) {
                continue;
            }
            $owner = $map->owner($table, $row[$key]);
            $legacyOwner = $map->source($table, $row[$key]);
            if ($source !== null && ($source !== $legacyOwner || $org !== $owner)) {
                throw new BackupFailure('legacy_reference');
            }
            $org = $owner;
            $source = $legacyOwner;
        }

        if ($org === null) {
            throw new BackupFailure('legacy_reference');
        }
        $map->selectSource($source);

        return $org;
    }

    /** @return array{int, int} organization and mapped ID */
    private function ownedReference(LegacyImportMap $map, string $table, mixed $objectId, mixed $ownerId): array
    {
        $org = $map->owner($table, $objectId);
        $source = LegacyImportMap::id($ownerId);
        if ($map->source($table, $objectId) !== $source) {
            throw new BackupFailure('legacy_reference');
        }
        $map->selectSource($source);

        return [$org, $map->get($table, $objectId, $org)];
    }

    /** @param array<string,mixed> $row */
    private function ownership(array $row, LegacyImportMap $map): void
    {
        [$org, $container] = $this->ownedReference($map, 'containers', $row['container_id'] ?? null, $row['owner_id'] ?? null);
        $person = $map->get('persons', $row['person_id'] ?? null, $org);
        DB::table('container_person_ownerships')->insert([
            'id' => $container, 'container_id' => $container, 'person_id' => $person,
            'organization_id' => $org, 'state_nonce' => str_replace('-', '', (string) Str::uuid()),
        ]);
    }

    /** @param array<string,mixed> $row */
    private function layout(array $row, LegacyImportMap $map): void
    {
        $kind = $row['object_type'] ?? null;
        $table = is_string($kind) ? (self::LAYOUT_OBJECTS[$kind] ?? null) : null;
        if ($table === null) {
            throw new BackupFailure('legacy_reference');
        }
        [$org, $id] = $this->ownedReference($map, $table, $row['object_id'] ?? null, $row['owner_id'] ?? null);
        $surface = $row['surface_type'] ?? null;
        if (! in_array($surface, ['shelf', 'equipment'], true)) {
            throw new BackupFailure('legacy_reference');
        }
        $target = $map->get(LegacyImportMap::MORPHS[$surface], $row['surface_id'] ?? null, $org);
        // Verify the placement's actual surface rather than trusting the portable geometry identity.
        $parent = DB::table($table)->where('organization_id', $org)->where('id', $id)->first();
        if ($parent === null) {
            throw new BackupFailure('legacy_reference');
        }
        $actual = $kind === 'container'
            ? ($parent->parent_type === $surface ? $parent->parent_id : null)
            : ($surface === 'shelf' ? ($parent->shelf_id ?? null) : ($parent->equipment_id ?? null));
        if ((string) $actual !== (string) $target) {
            throw new BackupFailure('legacy_reference');
        }
        DB::table('layout_positions')->updateOrInsert([$kind.'_id' => $id], [
            'id' => $this->shortflake->next(), 'organization_id' => $org,
            'x' => $row['x'] ?? null, 'z' => $row['z'] ?? null, 'yaw' => $row['yaw'] ?? null,
            'y_mm' => $row['yMm'] ?? 0, 'pitch' => $row['pitch'] ?? 0,
        ]);
    }
}
