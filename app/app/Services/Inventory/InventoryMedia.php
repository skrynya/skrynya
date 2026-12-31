<?php

namespace App\Services\Inventory;

use App\Models\Contracts\InventoryMediaOwner;
use Illuminate\Database\Eloquent\Model;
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

    public function store(Model&InventoryMediaOwner $entity, string $field, string $data): string
    {
        $bytes = self::normalize($field, $data);
        if ($bytes === null) {
            throw ValidationException::withMessages(['values.'.$field => __('location.invalid_image')]);
        }
        $path = $this->prefix($entity).Str::uuid().'.webp';
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('Could not store location image.');
        }

        return $path;
    }

    public function validPath(Model&InventoryMediaOwner $entity, ?string $path): bool
    {
        return $path !== null && preg_match('/\A'.preg_quote($this->prefix($entity), '/').'[a-f0-9-]{36}\.webp\z/D', $path) === 1;
    }

    public function url(Model&InventoryMediaOwner $entity, string $field, bool $api = false): ?string
    {
        if (! in_array($field, $entity->inventoryMediaFields(), true)) {
            return null;
        }
        $path = $entity->getAttribute($field);
        $version = is_string($path) && $this->validPath($entity, $path)
            ? substr(hash('sha256', $path), 0, 12)
            : ($field === 'image' ? LegacyDirectoryPhoto::revision($entity) : null);
        if ($version === null) {
            return null;
        }

        return route(($api ? 'api.v1.' : '').(str_replace('_', '-', $entity->getTable()).'.image'), [
            'organization' => $entity->getAttribute('organization_id'),
            $entity->inventoryMediaRouteParameter() => $entity->getKey(),
            'field' => $field,
            'v' => $version,
        ], absolute: false);
    }

    public function remove(Model&InventoryMediaOwner $entity, ?string $path): void
    {
        if ($this->validPath($entity, $path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function removeAll(Model&InventoryMediaOwner $entity): void
    {
        foreach ($entity->inventoryMediaFields() as $field) {
            $this->remove($entity, $entity->getAttribute($field));
        }
    }

    public function response(Model&InventoryMediaOwner $entity, string $field): StreamedResponse
    {
        abort_unless(in_array($field, $entity->inventoryMediaFields(), true), 404);
        $path = $entity->getAttribute($field);
        if ($field === 'image' && (! is_string($path) || ! $this->validPath($entity, $path))) {
            return LegacyDirectoryPhoto::response($entity);
        }
        abort_unless(is_string($path) && $this->validPath($entity, $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'image.webp', [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function prefix(Model&InventoryMediaOwner $entity): string
    {
        return 'inventory/'.$entity->getTable().'/'.$entity->getAttribute('organization_id').'/'.$entity->getKey().'/';
    }
}
