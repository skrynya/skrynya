<?php

namespace App\Services\Backups;

use Illuminate\Support\Facades\Storage;
use Skrynya\Laravel\BackupRestore\Manifest\BackupManifestData;
use Skrynya\Laravel\BackupRestore\Media\ArchiveMedia;
use Throwable;
use ZipArchive;

/** Per-operation media writes, tracked for rollback of the database transaction. */
final class BackupMediaRestorer
{
    /** @var list<string> */
    private array $written = [];

    public function __construct(private readonly ArchiveMedia $media) {}

    public function restore(ZipArchive $zip, BackupManifestData $manifest, string $directory): int
    {
        foreach ($manifest->checksums as $name => $checksum) {
            if (! str_starts_with($name, 'media/')) {
                continue;
            }
            $target = substr($name, strlen('media/'));
            $this->media->withVerifiedMember(
                $zip,
                $name,
                $checksum,
                1048576,
                $directory,
                fn ($stream) => $this->write($stream, $target, $checksum),
            );
        }

        return count($this->written);
    }

    /** @param resource $stream */
    private function write(mixed $stream, string $target, string $checksum): void
    {
        $disk = Storage::disk('local');
        // Paths are immutable UUIDs. Never overwrite different current files.
        if ($disk->exists($target)) {
            $this->verifyExisting($target, $checksum);

            return;
        }
        $payload = stream_get_contents($stream);
        if (! is_string($payload) || (@getimagesizefromstring($payload) ?: [null, null, null])[2] !== IMAGETYPE_WEBP) {
            throw new BackupFailure('invalid_archive');
        }
        $this->written[] = $target;
        if (! $disk->put($target, $payload)) {
            throw new BackupFailure('storage_unavailable');
        }
    }

    private function verifyExisting(string $target, string $checksum): void
    {
        $existing = Storage::disk('local')->readStream($target);
        if (! is_resource($existing)) {
            throw new BackupFailure('storage_unavailable');
        }
        try {
            $digest = hash_init('sha256');
            hash_update_stream($digest, $existing);
            if (! hash_equals($checksum, hash_final($digest))) {
                throw new BackupFailure('media_conflict');
            }
        } finally {
            fclose($existing);
        }
    }

    public function rollback(): void
    {
        foreach ($this->written as $target) {
            try {
                Storage::disk('local')->delete($target);
            } catch (Throwable) { /* Orphan file, never delete existing files. */
            }
        }
    }
}
