<?php

namespace App\Services\Organizations;

use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;

final class OrganizationLogo
{
    public const MAX_BYTES = 128 * 1024;

    public const MAX_DIMENSION = 512;

    /**
     * Decode only bounded raster images and re-encode to remove metadata and
     * trailing data. The small canonical logo is stored transactionally in extra.
     */
    public static function normalize(#[\SensitiveParameter] string $value): ?string
    {
        if (strlen($value) > (int) ceil(self::MAX_BYTES / 3) * 4 + 32) {
            return null;
        }

        [$header, $encoded] = array_pad(explode(',', $value, 2), 2, '');
        $type = match ($header) {
            'data:image/png;base64' => 'image/png',
            'data:image/jpeg;base64' => 'image/jpeg',
            'data:image/webp;base64' => 'image/webp',
            default => null,
        };
        if ($type === null || $encoded === '') {
            return null;
        }

        $bytes = base64_decode($encoded, true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES || base64_encode($bytes) !== $encoded) {
            return null;
        }

        try {
            $image = Image::fromBytes($bytes)->usingGd();

            // Laravel reads raster dimensions without decoding pixel data first.
            if ($image->mimeType() !== $type) {
                return null;
            }

            [$width, $height] = $image->dimensions();

            if (min($width, $height) < 1 || max($width, $height) > self::MAX_DIMENSION) {
                return null;
            }

            return $image->toPng()->toDataUri();
        } catch (ImageException) {
            return null;
        }
    }
}
