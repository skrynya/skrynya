<?php

namespace App\Services\Stickers;

use App\Models\Contracts\InventoryMediaOwner;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Images are served through authorized API routes or embedded from private storage for PDF. */
final class StickerMedia
{
    private const MAX_EMBEDDED_BYTES = 8 * 1024 * 1024;

    private const MAX_IMAGES = 256;

    private int $bytes = 0;

    /** @var array<string,string|null> */
    private array $cache = [];

    /** @var array<string,string> */
    private array $embedded = [];

    public function __construct(private readonly InventoryMedia $media, public readonly bool $api = false, private readonly bool $embed = false) {}

    /** @return array<string,string> */
    public function embedded(): array
    {
        return $this->embedded;
    }

    public function image(Model&InventoryMediaOwner $row): ?string
    {
        if (! $this->embed) {
            return $this->media->url($row, 'image', api: $this->api);
        }

        $path = $row->getAttribute('image');
        if (! is_string($path) || ! in_array('image', $row->inventoryMediaFields(), true) || ! $this->media->validPath($row, $path)) {
            return null;
        }
        if (array_key_exists($path, $this->cache)) {
            return $this->cache[$path];
        }
        if (count($this->cache) >= self::MAX_IMAGES || $this->bytes >= self::MAX_EMBEDDED_BYTES) {
            return null;
        }

        $disk = Storage::disk('local');
        $size = $disk->exists($path) ? $disk->size($path) : 0;
        if ($size <= 0 || $size > InventoryMedia::maxBytes('image') || $this->bytes + $size > self::MAX_EMBEDDED_BYTES) {
            return $this->cache[$path] = null;
        }
        $data = $disk->get($path);
        if (! is_string($data) || strlen($data) !== $size) {
            return $this->cache[$path] = null;
        }
        $this->bytes += $size;

        $key = hash('sha256', $path);
        $this->embedded[$key] = 'data:image/webp;base64,'.base64_encode($data);

        return $this->cache[$path] = 'skrynya-image:'.$key;
    }
}
