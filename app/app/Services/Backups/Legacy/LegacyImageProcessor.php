<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use App\Services\Inventory\InventoryMedia;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;

final class LegacyImageProcessor
{
    private const int MAX_SOURCE_DIMENSION = 8192;

    private const int MAX_SOURCE_PIXELS = 16000000;

    private const int MAX_OUTPUT_BYTES = 1048576;

    private readonly ImageManagerInterface $images;

    public function __construct()
    {
        // Preserve legacy raster orientation, use one frame and strip metadata.
        $this->images = ImageManager::usingDriver(Driver::class, autoOrientation: false, decodeAnimation: false, strip: true);
    }

    /** @return array{int, int, int}|null */
    public static function metadata(#[\SensitiveParameter] string $bytes): ?array
    {
        // Header-only probe BEFORE decoding pixels; keep the archive's stricter resource limits.
        if ($bytes === '' || strlen($bytes) > LegacyRemoteMedia::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > self::MAX_SOURCE_DIMENSION
            || $info[0] * $info[1] > self::MAX_SOURCE_PIXELS) {
            return null;
        }

        return [$info[0], $info[1], $info[2]];
    }

    public function webp(#[\SensitiveParameter] string $bytes, string $field, bool $embedded): ?string
    {
        $info = self::metadata($bytes);
        $image = $info === null ? null : $this->decode($bytes);
        if ($image === null) {
            if ($embedded) {
                throw new BackupFailure('invalid_archive');
            }

            return null;
        }

        try {
            $max = InventoryMedia::maxDimension($field);
            $webp = $image->scaleDown($max, $max)->encode(new WebpEncoder(quality: 85, strip: true))->toString();
        } catch (ImageException) {
            throw new BackupFailure('invalid_archive');
        }

        if ($webp === '' || strlen($webp) > self::MAX_OUTPUT_BYTES) {
            throw new BackupFailure('size_limit');
        }

        return $webp;
    }

    public function assertPrivatePhoto(#[\SensitiveParameter] string $jpeg, int $width, int $height): void
    {
        if (self::metadata($jpeg) !== [$width, $height, IMAGETYPE_JPEG]) {
            throw new BackupFailure('invalid_archive');
        }
        $image = $this->decode($jpeg);
        if ($image === null || $image->width() !== $width || $image->height() !== $height) {
            throw new BackupFailure('invalid_archive');
        }
    }

    private function decode(#[\SensitiveParameter] string $bytes): ?ImageInterface
    {
        try {
            // Use the binary decoder explicitly, never a path or URI decoder.
            return $this->images->decodeBinary($bytes);
        } catch (ImageException) {
            return null;
        }
    }
}
