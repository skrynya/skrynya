<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\Shortflake\Shortflake;
use ZipArchive;

/** Write mapped entity rows before deferred self-links and virtual bundle recipes. */
final readonly class LegacyEntityImporter
{
    public function __construct(private Shortflake $shortflake) {}

    public function import(LegacyImportPlan $plan, BackupManifestData $manifest, LegacyMedia $media, bool $restoreMedia): void
    {
        $map = $plan->map;
        $late = [];
        $bundles = [];
        foreach (LegacyArchive::ENTITIES as $table) {
            foreach ($plan->rows($table) as $source) {
                $sourceId = $source['id'];
                $org = $map->owner($table, $sourceId);
                $map->selectSource($map->source($table, $sourceId));
                $id = $map->get($table, $sourceId, $org);
                $row = $map->remapCodes($table, $map->adjusted($table, $source));
                $row = LegacyRows::normalize($table, $row, $map, $org, $id);

                if ($map->reused($table, $sourceId)) {
                    $this->mergeCatalog($plan->zip, $manifest, $media, $restoreMedia, $table, $row, $map);

                    continue;
                }

                if ($table === 'rooms' && DB::table('rooms')->where('url', $row['url'])->exists()) {
                    $row['url'] = substr($row['url'], 0, 230).'-'.$id;
                }
                $this->deferParent($table, $row, $late);
                if ($table === 'items') {
                    $this->deferBundle($row, $map, $bundles);
                }
                $row = $media->row($plan->zip, $manifest, $table, $row, $restoreMedia);
                DB::table($table)->insert(LegacyRows::columns($table, $row));
            }
        }
        foreach ($late as [$table, $org, $id, $field, $parent]) {
            DB::table($table)->where('organization_id', $org)->where('id', $id)->update([$field => $parent]);
        }
        foreach ($bundles as $row) {
            DB::table('item_bundle_components')->insert($row);
        }
    }

    /**
     * @param  array<array-key,mixed>  $late
     * @param  array<string,mixed>  $row
     */
    private function deferParent(string $table, array &$row, array &$late): void
    {
        $field = BackupSchema::SELF_LINKS[$table] ?? null;
        if ($table === 'categories' || $field === null || ! isset($row[$field])) {
            return;
        }

        $late[] = [$table, $row['organization_id'], $row['id'], $field, $row[$field]];
        $row[$field] = null;
    }

    /**
     * @param  array<array-key,mixed>  $bundles
     * @param  array<string,mixed>  $row
     */
    private function deferBundle(array &$row, LegacyImportMap $map, array &$bundles): void
    {
        if (empty($row['extra']['bundle_items'])) {
            return;
        }
        $recipe = $row['extra']['bundle_items'];
        if (! is_array($recipe) || (float) ($row['total_quantity'] ?? 0) !== 0.0) {
            throw new BackupFailure('legacy_reference');
        }
        foreach ($recipe as $position => $component) {
            if (! is_array($component)) {
                throw new BackupFailure('legacy_reference');
            }
            $bundles[] = [
                'id' => $this->shortflake->next(),
                'organization_id' => $row['organization_id'],
                'bundle_item_id' => $row['id'],
                'component_item_id' => $map->get('items', $component['item_id'] ?? null, $row['organization_id']),
                'quantity' => $component['quantity'] ?? null,
                'position' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        $row['bundle_mode'] = 'virtual';
        unset($row['extra']['bundle_items']);
    }

    /** @param array<string,mixed> $incoming */
    private function mergeCatalog(ZipArchive $zip, BackupManifestData $manifest, LegacyMedia $media, bool $restoreMedia, string $table, array $incoming, LegacyImportMap $map): void
    {
        $query = DB::table($table)->where('organization_id', $incoming['organization_id'])->where('id', $incoming['id']);
        $existing = $query->first();
        if ($existing === null || ! LegacyCatalogDeduplication::compatible($table, (array) $existing, $incoming)) {
            throw new BackupFailure('legacy_conflict');
        }
        $current = (array) $existing;
        // Copy missing archived media only; never replace a user's existing photo.
        foreach (['image', 'image_header', 'images'] as $field) {
            if (! empty($current[$field])) {
                unset($incoming[$field]);
            }
        }
        $incoming = $media->row($zip, $manifest, $table, $incoming, $restoreMedia);
        $merged = LegacyCatalogDeduplication::merge($table, $current, $incoming, $map->globalAttribute($incoming['id']));
        $writable = ['description', 'icon', 'color', 'image', 'image_header', 'translations', 'extra', 'options', 'unit_of_measurement_id', 'item_types'];
        $changes = Arr::only($merged, $writable);
        $query->update(LegacyRows::columns($table, $changes));
    }
}
