<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use Skrynya\Laravel\BackupRestore\Archive\ZipInspection;
use Skrynya\Laravel\BackupRestore\Json\JsonObjectStream;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use ZipArchive;

/** The legacy exporter used portable JSON rows, user ownership and optional private photo members. */
final readonly class LegacyArchive
{
    public const VERSIONS = ['1.0.0', '1.1.0', '2.0.0', '2.1.0', '3.0.0', '3.1.0'];

    public const PHOTO_MEMBER = 'private/directory-photos.v1.bin';

    public const REFERENCES = [
        'icon_categories' => 'name', 'icons' => 'name', 'currencies' => 'code', 'countries' => 'code',
        'unit_of_measurement_types' => 'code', 'unit_of_measurements' => 'name',
    ];

    public const ENTITIES = [
        'brands', 'categories', 'tags', 'item_types', 'custom_attributes', 'locations', 'floors', 'rooms',
        'equipment_types', 'equipments', 'equipment_sections', 'shelfs', 'container_types', 'persons', 'vehicles',
        'containers', 'items', 'item_collections', 'serial_numbers',
    ];

    public const PIVOTS = [
        'brand_category', 'category_custom_attribute', 'tag_custom_attribute', 'item_type_custom_attribute',
        'item_category_pivot', 'item_tag_pivot', 'item_collection_pivot', 'item_person', 'item_vehicle',
        'item_container', 'item_shelf', 'item_equipment', 'item_room',
    ];

    public const IGNORED = ['users', 'passkeys', 'roles', 'permissions', 'role_has_permissions', 'model_has_permissions', 'model_has_roles', 'permission_user', 'app_settings', 'notifications', 'changelogs'];

    public const SPECIAL = ['container_person_ownerships', 'layout_positions'];

    public function __construct(private ZipInspection $inspection) {}

    /** @param list<string> $names */
    public function validate(ZipArchive $zip, BackupManifestData $manifest, array $names): BackupManifestData
    {
        if (! in_array($manifest->version, self::VERSIONS, true) || $manifest->isEncrypted !== true || $manifest->includesMedia === null) {
            throw new BackupFailure('version_mismatch');
        }
        if (array_diff($names, ['manifest.json', ...array_keys($manifest->checksums)]) || array_diff(array_keys($manifest->checksums), $names)) {
            throw new BackupFailure('invalid_archive');
        }
        $allowed = [...array_keys(self::REFERENCES), ...self::ENTITIES, ...self::PIVOTS, ...self::IGNORED, ...self::SPECIAL];
        $mediaCount = $mediaBytes = 0;
        $tables = [];
        foreach ($manifest->checksums as $member => $hash) {
            $stat = $zip->statName($member);
            if ($stat === false || ! $this->safePath($member)) {
                throw new BackupFailure('invalid_archive');
            }
            if (preg_match('~^data/([a-z_]+)\.json$~D', $member, $m)) {
                $table = $m[1];
                if (! in_array($table, $allowed, true) || ! isset($manifest->stats[$table])) {
                    throw new BackupFailure('schema_mismatch');
                }
                $tables[] = $table;
                $limit = (int) config('backup_import.archive.max_table_bytes');
                if (! $this->inspection->sha256Matches($zip, $member, $hash, $limit)) {
                    throw new BackupFailure('invalid_archive');
                }
                $count = 0;
                foreach ($this->rows($zip, $table) as $row) {
                    $count++;
                }
                if ($count !== $manifest->stats[$table]) {
                    throw new BackupFailure('invalid_archive');
                }
            } elseif ($member === self::PHOTO_MEMBER) {
                foreach ($this->photos($zip, $manifest) as $photo) { /* exhaust and validate */
                }
            } elseif (str_starts_with($member, 'media/') && $manifest->includesMedia) {
                $mediaCount++;
                $mediaBytes += $stat['size'];
                if ($mediaCount > config('backup_import.archive.max_media_files') || $mediaBytes > config('backup_import.archive.max_media_bytes') || ! $this->inspection->sha256Matches($zip, $member, $hash, (int) config('backup_import.archive.max_media_bytes'))) {
                    throw new BackupFailure('size_limit');
                }
            } else {
                throw new BackupFailure('invalid_archive');
            }
        }
        if (! in_array('users', $tables, true) || ! in_array('items', $tables, true) || ($manifest->stats['media_files_count'] ?? 0) !== $mediaCount || ($manifest->stats['media_total_bytes'] ?? 0) !== $mediaBytes) {
            throw new BackupFailure('invalid_archive');
        }
        foreach ($manifest->stats as $key => $count) {
            if (! in_array($key, ['media_files_count', 'media_total_bytes', 'directory_photos_included', 'directory_photos_omitted'], true) && ! in_array($key, $tables, true)) {
                throw new BackupFailure('schema_mismatch');
            }
        }
        $photos = in_array($manifest->version, ['1.1.0', '2.1.0', '3.1.0'], true);
        if ($photos !== isset($manifest->checksums[self::PHOTO_MEMBER])) {
            throw new BackupFailure('invalid_archive');
        }

        return $manifest;
    }

    public function rows(ZipArchive $zip, string $table): \Generator
    {
        $name = 'data/'.$table.'.json';
        $stat = $zip->statName($name);
        if ($stat === false) {
            return;
        }
        $stream = $zip->getStream($name);
        if (! is_resource($stream)) {
            throw new BackupFailure('invalid_archive');
        }
        try {
            yield from JsonObjectStream::rows($stream, $stat['size'], config('backup_import.archive.max_table_bytes'), config('backup_import.archive.max_row_bytes'), distinctKeys: array_fill_keys(['id', 'owner_id', 'extra', 'translations', 'object_id', 'object_type'], true));
        } finally {
            fclose($stream);
        }
    }

    public function safePath(string $name): bool
    {
        foreach (explode('/', $name) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || preg_match('/[\\\\\x00-\x1f\x7f]/', $segment)) {
                return false;
            }
        }

        return true;
    }

    /** Portable v1 photo envelope: identity + bounded JPEG + digest. Never writes plaintext to disk. */
    public function photos(ZipArchive $zip, BackupManifestData $manifest): \Generator
    {
        if (! isset($manifest->checksums[self::PHOTO_MEMBER])) {
            return;
        }
        $stat = $zip->statName(self::PHOTO_MEMBER);
        if ($stat === false || $stat['size'] > 8405000 || $stat['size'] < 31) {
            throw new BackupFailure('invalid_archive');
        }
        $bytes = $this->inspection->readExact($zip, $stat['index'], $stat['size'], 8405000);
        if (! hash_equals($manifest->checksums[self::PHOTO_MEMBER], hash('sha256', $bytes)) || substr($bytes, 0, 8) !== "SKRYDPH\x01") {
            throw new BackupFailure('invalid_archive');
        }
        $header = unpack('Cflag/ncount', substr($bytes, 8, 3));
        if ($header === false) {
            throw new BackupFailure('invalid_archive');
        }
        ['flag' => $flag, 'count' => $count] = $header;
        if (! in_array($flag, [1, 2], true) || $count < 1 || $count > 256 || ($manifest->stats['directory_photos_included'] ?? null) !== ($flag === 1 ? $count : 0) || ($manifest->stats['directory_photos_omitted'] ?? null) !== ($flag === 2 ? $count : 0)) {
            throw new BackupFailure('invalid_archive');
        }
        $offset = 11;
        $seen = [];
        $total = 0;
        for ($i = 0; $i < $count; $i++) {
            if (strlen($bytes) - $offset < 20) {
                throw new BackupFailure('invalid_archive');
            }
            $target = unpack('Ctype/a19id', substr($bytes, $offset, 20));
            if ($target === false) {
                throw new BackupFailure('invalid_archive');
            }
            $offset += 20;
            $kind = match ($target['type']) {
                1 => 'person',2 => 'vehicle',default => throw new BackupFailure('invalid_archive')
            };
            $id = ltrim($target['id'], '0');
            if (! preg_match('/^[1-9][0-9]{0,18}$/D', $id) || isset($seen[$kind.':'.$id])) {
                throw new BackupFailure('invalid_archive');
            }
            $seen[$kind.':'.$id] = true;
            if ($flag === 2) {
                yield ['kind' => $kind, 'id' => $id, 'jpeg' => null];

                continue;
            }
            if (strlen($bytes) - $offset < 40) {
                throw new BackupFailure('invalid_archive');
            }
            $head = unpack('nwidth/nheight/Nsize/a32digest', substr($bytes, $offset, 40));
            if ($head === false) {
                throw new BackupFailure('invalid_archive');
            }
            $offset += 40;
            $size = $head['size'];
            $total += $size;
            if ($size < 1 || $size > 262144 || $total > 8388608 || $size > strlen($bytes) - $offset || min($head['width'], $head['height']) < 1 || max($head['width'], $head['height']) > 1024) {
                throw new BackupFailure('invalid_archive');
            }
            $jpeg = substr($bytes, $offset, $size);
            $offset += $size;
            $info = LegacyImageProcessor::metadata($jpeg);
            if (! hash_equals($head['digest'], hash('sha256', $jpeg, true)) || $info === null || $info[2] !== IMAGETYPE_JPEG || $info[0] !== $head['width'] || $info[1] !== $head['height']) {
                throw new BackupFailure('invalid_archive');
            }
            yield ['kind' => $kind, 'id' => $id, 'jpeg' => $jpeg, 'width' => $head['width'], 'height' => $head['height']];
        }
        if ($offset !== strlen($bytes)) {
            throw new BackupFailure('invalid_archive');
        }
    }
}
