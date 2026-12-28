<?php

use App\Services\Backups\BackupFailure;
use App\Services\Backups\Legacy\LegacyImageProcessor;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;

it('uses bounded proportional WebP conversion for regular images and covers without upscaling', function (): void {
    $manager = ImageManager::usingDriver(Driver::class);
    $input = $manager->createImage(1800, 900)->encode(new PngEncoder)->toString();
    $processor = new LegacyImageProcessor;
    expect(LegacyImageProcessor::metadata($processor->webp($input, 'image', true)))->toBe([512, 256, IMAGETYPE_WEBP])
        ->and(LegacyImageProcessor::metadata($processor->webp($input, 'image_header', true)))->toBe([1600, 800, IMAGETYPE_WEBP]);
    $small = $manager->createImage(24, 12)->encode(new PngEncoder)->toString();
    expect(LegacyImageProcessor::metadata($processor->webp($small, 'images', true)))->toBe([24, 12, IMAGETYPE_WEBP]);
});

it('rejects oversized rasters before decoding, rejects corrupt archive images and skips invalid remote images', function (): void {
    $manager = ImageManager::usingDriver(Driver::class);
    $input = $manager->createImage(32, 32)->encode(new PngEncoder)->toString();
    // Replace only the dimensions in the PNG header; no huge raster is allocated.
    $oversized = substr_replace($input, pack('NN', 8192, 8192), 16, 8);
    $processor = new LegacyImageProcessor;
    expect(LegacyImageProcessor::metadata($oversized))->toBeNull()
        ->and($processor->webp($oversized, 'image', false))->toBeNull()
        ->and(fn () => $processor->webp($oversized, 'image', true))->toThrow(BackupFailure::class);
    $truncated = substr($input, 0, 33);
    // libpng intentionally diagnoses corrupt input; treat that exact decoder warning as expected.
    $previous = set_error_handler(function (int $level, string $message, string $file, int $line) use (&$previous): bool {
        if ($level === E_WARNING && str_starts_with($message, 'imagecreatefromstring():')) {
            return true;
        }

        return $previous ? (bool) $previous($level, $message, $file, $line) : false;
    });
    try {
        expect($processor->webp($truncated, 'image', false))->toBeNull()
            ->and(fn () => $processor->webp($truncated, 'image', true))->toThrow(BackupFailure::class);
    } finally {
        restore_error_handler();
    }
    expect($processor->webp('<svg width="10" height="10"/>', 'image', false))->toBeNull();
});

it('validates private JPEG dimensions by decoding without re-encoding the original bytes', function (): void {
    $jpeg = ImageManager::usingDriver(Driver::class)->createImage(30, 20)->encode(new JpegEncoder)->toString();
    $processor = new LegacyImageProcessor;
    $processor->assertPrivatePhoto($jpeg, 30, 20);
    expect(fn () => $processor->assertPrivatePhoto($jpeg, 20, 30))->toThrow(BackupFailure::class)
        ->and(fn () => $processor->assertPrivatePhoto(substr($jpeg, 0, 10), 30, 20))->toThrow(BackupFailure::class);
});
