<?php

namespace App\Services\Inventory;

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Room\Room;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InventoryMedia
{
    public const FIELDS = ['image', 'image_header'];

    public static function maxBytes(string $field): int
    {
        return $field === 'image_header' ? 384 * 1024 : 128 * 1024;
    }

    public static function maxDimension(string $field): int
    {
        return $field === 'image_header' ? 1600 : 512;
    }

    public static function normalize(string $field, #[\SensitiveParameter] string $data): ?string
    {
        $max = self::maxBytes($field);
        if (strlen($data) > (int) ceil($max / 3) * 4 + 32) {
            return null;
        }
        [$header, $encoded] = array_pad(explode(',', $data, 2), 2, '');
        $mime = match ($header) {
            'data:image/png;base64' => 'image/png',
            'data:image/jpeg;base64' => 'image/jpeg',
            'data:image/webp;base64' => 'image/webp',
            default => null,
        };
        $bytes = base64_decode($encoded, true);
        if ($mime === null || $bytes === false || $bytes === '' || strlen($bytes) > $max || base64_encode($bytes) !== $encoded) {
            return null;
        }
        try {
            $image = Image::fromBytes($bytes)->usingGd();
            if ($image->mimeType() !== $mime) {
                return null;
            }
            [$width, $height] = $image->dimensions();
            if (min($width, $height) < 1 || max($width, $height) > self::maxDimension($field)) {
                return null;
            }

            $result = $image->toWebp()->quality(85)->toBytes();

            return strlen($result) <= $max ? $result : null;
        } catch (ImageException) {
            return null;
        }
    }

    /** @return array<string, list<mixed>> */
    public static function rules(bool $existing): array
    {
        $rules = [];
        foreach (self::FIELDS as $field) {
            $rules[$field] = [
                'nullable', 'string', 'max:'.((int) ceil(self::maxBytes($field) / 3) * 4 + 32),
                function ($attribute, $value, $fail) use ($field, $existing): void {
                    if ($existing && $value === 'keep') {
                        return;
                    }
                    if (! is_string($value) || self::normalize($field, $value) === null) {
                        $fail(__('location.invalid_image'));
                    }
                },
            ];
        }

        return $rules;
    }

    public function store(Location|Floor|Room $location, string $field, string $data): string
    {
        $bytes = self::normalize($field, $data);
        if ($bytes === null) {
            throw ValidationException::withMessages(['values.'.$field => __('location.invalid_image')]);
        }
        $path = $this->prefix($location).Str::uuid().'.webp';
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('Could not store location image.');
        }

        return $path;
    }

    public function validPath(Location|Floor|Room $location, ?string $path): bool
    {
        return $path !== null && preg_match('/\A'.preg_quote($this->prefix($location), '/').'[a-f0-9-]{36}\.webp\z/D', $path) === 1;
    }

    public function url(Location|Floor|Room $location, string $field, bool $api = false): ?string
    {
        if (! in_array($field, self::FIELDS, true)) {
            return null;
        }
        $path = $location->getAttribute($field);
        if (! is_string($path) || ! $this->validPath($location, $path)) {
            return null;
        }

        return route(($api ? 'api.v1.' : '').($this->entityKey($location).'s.image'), [
            'organization' => $location->organization_id,
            $this->entityKey($location) => $location->id,
            'field' => $field,
            'v' => substr(hash('sha256', $path), 0, 12),
        ], absolute: false);
    }

    public function remove(Location|Floor|Room $location, ?string $path): void
    {
        if ($this->validPath($location, $path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function removeAll(Location|Floor|Room $entity): void
    {
        foreach (self::FIELDS as $field) {
            $this->remove($entity, $entity->getAttribute($field));
        }
    }

    public function response(Location|Floor|Room $location, string $field): StreamedResponse
    {
        abort_unless(in_array($field, self::FIELDS, true), 404);
        $path = $location->getAttribute($field);
        abort_unless(is_string($path) && $this->validPath($location, $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'image.webp', [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function entityKey(Location|Floor|Room $entity): string
    {
        return match (true) {
            $entity instanceof Room => 'room',
            $entity instanceof Floor => 'floor',
            default => 'location',
        };
    }

    private function prefix(Location|Floor|Room $location): string
    {
        return 'inventory/'.($this->entityKey($location).'s').'/'.$location->organization_id.'/'.$location->id.'/';
    }
}
