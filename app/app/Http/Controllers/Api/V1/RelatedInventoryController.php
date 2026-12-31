<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Responses\ApiPagination;
use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Services\Floors\FloorAccess;
use App\Services\Floors\FloorDirectory;
use App\Services\Inventory\InventoryRelatedSections;
use App\Services\Locations\LocationAccess;
use App\Services\Locations\LocationDirectory;
use App\Services\Rooms\RoomAccess;
use App\Services\Rooms\RoomDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class RelatedInventoryController
{
    public function __construct(private InventoryRelatedSections $related) {}

    public function location(Request $request, int $organization, int $location, LocationAccess $access, LocationDirectory $directory): JsonResponse
    {
        $target = $access->resolve($request, $organization);

        return $this->list($access->find($target, $location), $directory->capabilities($request->user(), $target), $request->route('relation'));
    }

    public function floor(Request $request, int $organization, int $floor, FloorAccess $access, FloorDirectory $directory): JsonResponse
    {
        $target = $access->resolve($request, $organization);

        return $this->list(Floor::query()->forOrganization($target)->findOrFail($floor), $directory->capabilities($request->user(), $target), $request->route('relation'));
    }

    public function room(Request $request, int $organization, int $room, RoomAccess $access, RoomDirectory $directory): JsonResponse
    {
        $target = $access->resolve($request, $organization);

        return $this->list(Room::query()->forOrganization($target)->findOrFail($room), $directory->capabilities($request->user(), $target), $request->route('relation'));
    }

    /** @param array<string,bool> $capabilities */
    private function list(Location|Floor|Room $entity, array $capabilities, string $key): JsonResponse
    {
        $source = $this->related->sources($entity, $capabilities, api: true)[$key] ?? null;
        abort_unless($source !== null, 403);
        $page = ($source->query)()->paginate(ApiPagination::perPage())->withQueryString()->through($source->present);

        return response()->json(ApiPagination::format($page));
    }
}
