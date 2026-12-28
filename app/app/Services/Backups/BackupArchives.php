<?php

namespace App\Services\Backups;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Skrynya\Laravel\BackupRestore\Storage\ArchiveStorage;

final readonly class BackupArchives
{
    public const FILENAME = '[a-z0-9][a-z0-9_-]{2,190}\.zip';

    public const UPLOAD = 'upload-[a-f0-9-]{36}\.zip';

    public function __construct(private ArchiveStorage $storage) {}

    public function disk(): FilesystemAdapter
    {
        $name = (string) config('backup_import.storage.disk');
        if (config('filesystems.disks.'.$name.'.driver') !== 'local') {
            throw new BackupFailure('storage_unavailable');
        }

        return Storage::disk($name);
    }

    public function prefix(): string
    {
        $prefix = trim((string) config('backup_import.storage.prefix'), '/');
        if ($prefix === '' || preg_match('~\A(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\z~D', $prefix) !== 1) {
            throw new BackupFailure('storage_unavailable');
        }

        return $prefix;
    }

    public function key(string $name, bool $upload = false): string
    {
        if (! preg_match('~\A'.($upload ? self::UPLOAD : self::FILENAME).'\z~D', $name)) {
            throw new BackupFailure('archive_missing');
        }

        return $this->prefix().($upload ? '/uploads/' : '/archives/').$name;
    }

    public function path(string $name, bool $upload = false): string
    {
        $key = $this->key($name, $upload);
        $disk = $this->disk();
        if (! $disk->exists($key)) {
            throw new BackupFailure('archive_missing');
        }
        $path = $disk->path($key);
        if (! is_file($path) || is_link($path) || $disk->size($key) > (int) config('backup_import.archive.max_bytes')) {
            throw new BackupFailure('size_limit');
        }

        return $path;
    }

    public function staging(): string
    {
        $directory = storage_path('app/private/backup-work');
        File::ensureDirectoryExists($directory, 0700);
        $path = $directory.'/'.Str::uuid();
        File::makeDirectory($path, 0700);

        return $path;
    }

    /** @return list<array{name:string,bytes:int,modified:int}> */
    public function list(): array
    {
        $disk = $this->disk();
        $rows = [];
        foreach ($disk->files($this->prefix().'/archives') as $key) {
            $name = basename($key);
            if (! preg_match('~\A'.self::FILENAME.'\z~D', $name)) {
                continue;
            }
            $rows[] = ['name' => $name, 'bytes' => $disk->size($key), 'modified' => $disk->lastModified($key)];
        }
        usort($rows, fn ($a, $b) => $b['modified'] <=> $a['modified'] ?: strcmp($b['name'], $a['name']));

        return $rows;
    }

    /** @return array{name:string,bytes:int} */
    public function publish(string $local, ?string $label = null): array
    {
        if (($bytes = filesize($local)) === false || $bytes > (int) config('backup_import.archive.max_bytes')) {
            throw new BackupFailure('size_limit');
        }
        $slug = substr(Str::slug($label ?? 'backup'), 0, 70) ?: 'backup';
        $name = $slug.'-'.now('UTC')->format('Ymd-His').'-'.Str::uuid().'.zip';
        $key = $this->key($name);
        $disk = $this->disk();
        // Publish only a fully written archive. The temporary key is never listed.
        $temporary = $key.'.partial';
        try {
            $stored = $this->storage->store($disk, $temporary, $local);
            if (! $disk->move($temporary, $key)) {
                throw new BackupFailure('storage_unavailable');
            }

            return ['name' => $name, 'bytes' => $stored['size_bytes']];
        } finally {
            if ($disk->exists($temporary)) {
                $disk->delete($temporary);
            }
        }
    }

    public function stage(UploadedFile $file): string
    {
        $name = 'upload-'.Str::uuid().'.zip';
        $key = $this->key($name, true);
        $path = $file->getRealPath();
        if ($path === false) {
            throw new BackupFailure('invalid_upload');
        }
        try {
            $this->storage->store($this->disk(), $key, $path);
        } catch (\Throwable $error) {
            $this->delete($name, true);
            throw $error;
        }

        return $name;
    }

    public function delete(string $name, bool $upload = false): void
    {
        $key = $this->key($name, $upload);
        if ($this->disk()->exists($key)) {
            $this->disk()->delete($key);
        }
    }

    public function hash(string $name, bool $upload = false): string
    {
        return hash_file('sha256', $this->path($name, $upload)) ?: throw new BackupFailure('archive_missing');
    }
}
