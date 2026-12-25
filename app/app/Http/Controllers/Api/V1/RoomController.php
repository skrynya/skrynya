<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\EntityResource;
use App\Models\Room\Room;
use App\Services\Inventory\InventoryMedia;
use App\Services\Rooms\RoomAccess;
use App\Services\Rooms\RoomDirectory;
use App\Services\Rooms\RoomFields;
use App\Services\Rooms\RoomWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class RoomController
{
    public function __construct(private RoomAccess $access, private RoomDirectory $directory, private RoomWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        return response()->json($this->directory->index($request, $this->access->resolve($request, $organization), api: true));
    }

    public function show(Request $request, int $organization, int $room): JsonResponse
    {
        return response()->json($this->directory->show($request, $this->access->resolve($request, $organization), $room, api: true));
    }

    public function showByUrl(Request $request, string $url): JsonResponse
    {
        [$room, $permissions] = $this->access->resolveByUrl($request, $url);

        return response()->json(['data' => EntityResource::present($room, detail: true), 'capabilities' => $this->directory->capabilitiesFor($permissions)]);
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'create');
        $room = $this->writer->save($target, RoomFields::input($request));

        return response()->json(['data' => EntityResource::present($room, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)], 201);
    }

    public function update(Request $request, int $organization, int $room): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'edit');
        $row = $this->writer->save($target, RoomFields::input($request), $room, partial: true);

        return response()->json(['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)]);
    }

    public function destroy(Request $request, int $organization, int $room): Response
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $room);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $room, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response(Room::query()->forOrganization($target)->findOrFail($room), $field);
    }
}
