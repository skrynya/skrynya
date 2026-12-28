<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupSchema;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\Shortflake\Shortflake;
use ZipArchive;

/** Import an old user-owned archive into the selected organization, never overwrite accounts or ACLs. */
final readonly class LegacyBackupImporter
{
    public function __construct(
        private LegacyArchive $archive,
        private Shortflake $shortflake,
        private BackupSchema $schema,
        private LegacyEntityImporter $entities,
        private LegacyRelationImporter $relations,
    ) {}

    /** @return array<string, mixed> */
    public function import(ZipArchive $zip, BackupManifestData $manifest, int $organizationId, bool $restoreMedia, LegacyMedia $media): array
    {
        $plan = LegacyImportPlan::build($this->archive, $zip, new LegacyImportMap($organizationId, $this->shortflake));
        $this->entities->import($plan, $manifest, $media, $restoreMedia);
        $this->relations->import($plan);
        $this->schema->validateTrees();
        $photos = $media->privatePhotos($zip, $manifest, $plan->map, $restoreMedia);

        return [
            'organization_ids' => $plan->map->organizations(),
            'media_count' => $media->count(),
            'media_unavailable' => $media->unavailable(),
            'private_photos' => $photos,
            'reused_references' => $plan->map->reusedCount(),
        ];
    }
}
