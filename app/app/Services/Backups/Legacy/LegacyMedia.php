<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Skrynya\Laravel\BackupRestore\Archive\ZipInspection;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\Shortflake\Shortflake;
use ZipArchive;

final class LegacyMedia
{
    /** @var list<string> */
    private array $written = [];

    private int $unavailable = 0;

    /** @var array<string,string|null> */
    private array $remote = [];

    public function __construct(private readonly LegacyArchive $archive, private readonly ZipInspection $inspection, private readonly Shortflake $shortflake, private readonly LegacyRemoteMedia $remoteMedia, private readonly LegacyImageProcessor $images) {}

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    public function row(ZipArchive $zip, BackupManifestData $manifest, string $table, array $row, bool $restore): array
    {
        $extra = LegacyRows::object($row['extra'] ?? null);
        $references = [];
        if ($table === 'serial_numbers' && is_string($extra['image'] ?? null) && $extra['image'] !== '') {
            $source = $extra['image'];
            $target = $restore ? $this->convert($zip, $manifest, $table, $row, 'image', $source) : null;
            if ($target === null) {
                $references['image'][] = $source;
                unset($extra['image']);
                $this->unavailable++;
            } else {
                $extra['image'] = $target;
            }
        }
        foreach (['image', 'image_header', 'images'] as $field) {
            if (! array_key_exists($field, $row) || $row[$field] === null) {
                continue;
            }
            $values = $field === 'images' ? LegacyRows::object($row[$field]) : [$row[$field]];
            $paths = [];
            foreach ($values as $path) {
                if (! is_string($path) || $path === '') {
                    continue;
                }
                $target = $restore ? $this->convert($zip, $manifest, $table, $row, $field, $path) : null;
                if ($target !== null) {
                    $paths[] = $target;
                } else {
                    $references[$field][] = $path;
                    $this->unavailable++;
                }
            }
            $row[$field] = $field === 'images' ? $paths : ($paths[0] ?? null);
        }
        if ($references !== []) {
            $extra['legacy_media_references'] = $references;
        }
        $row['extra'] = $extra;

        return $row;
    }

    /**
     * @param  array<string,mixed>  $row
     * @return iterable<string>
     */
    public static function references(array $row, ?string $table = null): iterable
    {
        if ($table === 'serial_numbers') {
            $extra = LegacyRows::object($row['extra'] ?? null);
            if (is_string($extra['image'] ?? null) && $extra['image'] !== '') {
                yield $extra['image'];
            }
        }
        foreach (['image', 'image_header', 'images'] as $field) {
            $values = $field === 'images' ? LegacyRows::object($row[$field] ?? null) : [$row[$field] ?? null];
            foreach ($values as $value) {
                if (is_string($value) && $value !== '') {
                    yield $value;
                }
            }
        }
    }

    /** @return list<string> */
    public function origins(ZipArchive $zip): array
    {
        $origins = [];
        foreach (LegacyArchive::ENTITIES as $table) {
            foreach ($this->archive->rows($zip, $table) as $row) {
                foreach (self::references($row, $table) as $reference) {
                    if ($origin = LegacyRemoteMedia::origin($reference)) {
                        $origins[$origin] = true;
                    }
                }
            }
        }

        return array_slice(array_keys($origins), 0, 8);
    }

    // Requests happen before the database is locked. The operator explicitly selects
    // a verified origin from the manifest preview, and failed downloads are non-fatal.
    public function prepareRemote(ZipArchive $zip, BackupManifestData $manifest, string $origin, string $directory): void
    {
        if (! in_array($origin, $this->origins($zip), true)) {
            throw new BackupFailure('invalid_archive');
        }
        $deadline = microtime(true) + 180;
        $total = 0;
        $attempts = 0;
        foreach (LegacyArchive::ENTITIES as $table) {
            foreach ($this->archive->rows($zip, $table) as $row) {
                foreach (self::references($row, $table) as $reference) {
                    if ($attempts >= 1000 || $total >= 128 * 1024 * 1024 || microtime(true) > $deadline) {
                        return;
                    }
                    if (LegacyRemoteMedia::origin($reference) !== $origin || array_key_exists($reference, $this->remote) || $this->member($manifest, $reference) !== null) {
                        continue;
                    }
                    $attempts++;
                    $this->remote[$reference] = null;
                    $bytes = $this->remoteMedia->fetch($reference, $origin);
                    if ($bytes === null || LegacyImageProcessor::metadata($bytes) === null) {
                        continue;
                    }
                    $total += strlen($bytes);
                    if ($total > 128 * 1024 * 1024) {
                        return;
                    }
                    $path = $directory.'/remote-'.hash('sha256', $reference);
                    if (file_put_contents($path, $bytes) === false) {
                        throw new BackupFailure('storage_unavailable');
                    }
                    $this->remote[$reference] = $path;
                }
            }
        }
    }

    private function member(BackupManifestData $manifest, string $source): ?string
    {
        // A legacy URL can point to an included public-disk path. Resolve only exact archive members,
        // never contact a remote server or follow a URI to a local file.
        $path = str_contains($source, '://') ? parse_url($source, PHP_URL_PATH) : $source;
        if (! is_string($path)) {
            return null;
        }
        $path = ltrim(rawurldecode($path), '/');
        $candidates = [$path];
        if (str_starts_with($path, 'storage/')) {
            $candidates[] = substr($path, strlen('storage/'));
        }
        $name = null;
        foreach ($candidates as $candidate) {
            if ($this->archive->safePath($candidate) && isset($manifest->checksums['media/'.$candidate])) {
                $name = 'media/'.$candidate;
                break;
            }
        }

        return $name;
    }

    /** @param array<string,mixed> $row */
    private function convert(ZipArchive $zip, BackupManifestData $manifest, string $table, array $row, string $field, string $source): ?string
    {
        $name = $this->member($manifest, $source);
        if ($name === null) {
            $path = $this->remote[$source] ?? null;
            if ($path === null) {
                return null;
            }
            $bytes = file_get_contents($path);
            if (! is_string($bytes)) {
                return null;
            }
        } else {
            $stat = $zip->statName($name);
            if ($stat === false || $stat['size'] > LegacyRemoteMedia::MAX_BYTES) {
                throw new BackupFailure('size_limit');
            }
            $bytes = $this->inspection->readExact($zip, $stat['index'], $stat['size'], LegacyRemoteMedia::MAX_BYTES);
            if (! hash_equals($manifest->checksums[$name], hash('sha256', $bytes))) {
                throw new BackupFailure('invalid_archive');
            }
        }
        $webp = $this->images->webp($bytes, $field, $name !== null);
        if ($webp === null) {
            return null;
        }

        $target = sprintf('inventory/%s/%s/%s/%s.webp', $table, $row['organization_id'], $row['id'], Str::uuid());
        $this->written[] = $target;
        if (! Storage::disk('local')->put($target, $webp)) {
            throw new BackupFailure('storage_unavailable');
        }

        return $target;
    }

    public function privatePhotos(ZipArchive $zip, BackupManifestData $manifest, LegacyImportMap $map, bool $restore): int
    {
        $count = 0;
        foreach ($this->archive->photos($zip, $manifest) as $photo) {
            $table = $photo['kind'] === 'person' ? 'persons' : 'vehicles';
            $map->selectSource($map->source($table, $photo['id']));
            $id = $map->get($table, $photo['id']);
            $organization = $map->owner($table, $photo['id']);
            if (! $restore || $photo['jpeg'] === null) {
                continue;
            }
            $this->images->assertPrivatePhoto($photo['jpeg'], $photo['width'], $photo['height']);
            // Re-encrypt with the new application's key and the new exact target ID.
            $ciphertext = Crypt::encryptString("skrynya-directory-photo-v1\0".$photo['kind']."\0".$id."\0".$photo['jpeg']);
            if (strlen($ciphertext) > 491520) {
                throw new BackupFailure('size_limit');
            }
            DB::table('directory_photos')->insert([
                'id' => $this->shortflake->next(), 'organization_id' => $organization,
                'person_id' => $photo['kind'] === 'person' ? $id : null, 'vehicle_id' => $photo['kind'] === 'vehicle' ? $id : null,
                'revision' => (string) Str::uuid(), 'ciphertext' => $ciphertext, 'width' => $photo['width'], 'height' => $photo['height'], 'raster_bytes' => strlen($photo['jpeg']),
            ]);
            $count++;
        }

        return $count;
    }

    public function count(): int
    {
        return count($this->written);
    }

    public function unavailable(): int
    {
        return $this->unavailable;
    }

    public function rollback(): void
    {
        foreach ($this->written as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
