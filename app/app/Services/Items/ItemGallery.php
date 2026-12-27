<?php

namespace App\Services\Items;

use App\Models\Items\Item;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final readonly class ItemGallery
{
    public const MAX_IMAGES = 12;

    public function __construct(private InventoryMedia $media) {}

    /**
     * @return list<string>
     */
    public function paths(Item $item): array
    {
        return array_values(array_filter($item->images ?? [], fn ($path) => is_string($path) && $this->media->validPath($item, $path)));
    }

    /**
     * @return list<array{key:string,url:string}>
     */
    public function urls(Item $item, bool $api = false): array
    {
        return array_map(fn ($path) => ['key' => basename($path), 'url' => route(($api ? 'api.v1.' : '').'items.gallery-image', ['organization' => $item->organization_id, 'item' => $item->id, 'image' => basename($path)], absolute: false)], $this->paths($item));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function add(Organization $org, int $id, array $input): void
    {
        $legacy = array_key_exists('image', $input) && ! array_key_exists('images', $input);
        $rules = InventoryMedia::rules(false)['image'];
        if ($legacy) {
            $data = Validator::make($input, ['image' => ['required', ...$rules]])->validate();
            $uploads = [$data['image']];
        } else {
            $data = Validator::make($input, [
                'image' => ['missing'],
                'images' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.self::MAX_IMAGES],
                'images.*' => ['bail', 'required', ...$rules],
            ])->validate();
            $uploads = $data['images'];
        }
        $paths = [];
        $item = null;
        try {
            DB::transaction(function () use ($org, $id, $uploads, $legacy, &$item, &$paths): void {
                $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $images = $item->images ?? [];
                if (count($images) + count($uploads) > self::MAX_IMAGES) {
                    throw ValidationException::withMessages([$legacy ? 'image' : 'images' => __('item.gallery_limit')]);
                }
                foreach ($uploads as $upload) {
                    $paths[] = $this->media->store($item, 'image', $upload);
                }
                $item->images = [...$images, ...$paths];
                $item->save();
            });
        } catch (Throwable $error) {
            if ($item) {
                foreach ($paths as $path) {
                    $this->media->remove($item, $path);
                }
            }
            throw $error;
        }
    }

    public function delete(Organization $org, int $id, string $key): void
    {
        [$item, $path] = DB::transaction(function () use ($org, $id, $key): array {
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $path = $this->path($item, $key);
            $item->images = array_values(array_filter($item->images ?? [], fn ($candidate) => $candidate !== $path));
            $item->save();

            return [$item, $path];
        });
        $this->media->remove($item, $path);
    }

    private function path(Item $item, string $key): string
    {
        foreach ($this->paths($item) as $path) {
            if (basename($path) === $key) {
                return $path;
            }
        }
        abort(404);
    }

    public function response(Item $item, string $key): StreamedResponse
    {
        $path = $this->path($item, $key);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'image.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
