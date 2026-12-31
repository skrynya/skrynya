<?php

namespace App\Services\Vehicles;

use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Existing vehicle gallery photos are private, read-only WebP assets. */
final readonly class VehicleGallery
{
    public function __construct(private InventoryMedia $media) {}

    /** @return list<string> */
    private function paths(Vehicle $vehicle): array
    {
        return array_values(array_filter($vehicle->images ?? [], fn ($path) => is_string($path) && $this->media->validPath($vehicle, $path)));
    }

    /** @return list<array{key:string,url:string}> */
    public function urls(Vehicle $vehicle, bool $api): array
    {
        return array_map(fn ($path) => ['key' => basename($path), 'url' => route(($api ? 'api.v1.' : '').'vehicles.gallery-image', ['organization' => $vehicle->organization_id, 'vehicle' => $vehicle->id, 'image' => basename($path)], absolute: false)], $this->paths($vehicle));
    }

    public function response(Vehicle $vehicle, string $key): StreamedResponse
    {
        foreach ($this->paths($vehicle) as $path) {
            if (basename($path) === $key && Storage::disk('local')->exists($path)) {
                return Storage::disk('local')->response($path, 'image.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
            }
        }
        abort(404);
    }
}
