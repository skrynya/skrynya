<?php

namespace App\Services\Backups;

use Illuminate\Support\Facades\Storage;

final class BackupMediaPaths
{
    /**
     * @param  array<string,mixed>  $row
     * @return list<string>
     */
    public static function fromRow(string $table, array $row): array
    {
        if (! isset($row['organization_id'], $row['id'])) {
            return [];
        }
        $images = $row['images'] ?? null;
        $images = is_string($images) ? json_decode($images, true) : null;
        $extra = $table === 'serial_numbers' ? ($row['extra'] ?? null) : null;
        $extra = is_string($extra) ? json_decode($extra, true) : $extra;
        $candidates = [
            is_array($extra) ? ($extra['image'] ?? null) : null,
            $row['image'] ?? null,
            $row['image_header'] ?? null,
            ...(is_array($images) ? array_values($images) : []),
        ];
        $prefix = sprintf('inventory/%s/%s/%s/', $table, $row['organization_id'], $row['id']);
        $pattern = sprintf('~\A%s[a-f0-9-]{36}\.webp\z~D', preg_quote($prefix, '~'));
        $valid = array_filter($candidates, fn ($path) => is_string($path) && preg_match($pattern, $path) === 1);

        return array_values(array_unique($valid));
    }

    /**
     * @param  list<string>  $paths
     * @return iterable<string, \Closure():resource>
     */
    public static function sources(array $paths): iterable
    {
        foreach ($paths as $path) {
            yield 'media/'.$path => static function () use ($path) {
                $stream = Storage::disk('local')->readStream($path);
                if (! is_resource($stream)) {
                    throw new BackupFailure('media_missing');
                }

                return $stream;
            };
        }
    }
}
