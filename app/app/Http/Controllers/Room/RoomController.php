<?php

namespace App\Http\Controllers\Room;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\Room\Room;
use App\Services\Inventory\InventoryMedia;
use App\Services\Rooms\RoomAccess;
use App\Services\Rooms\RoomDirectory;
use App\Services\Rooms\RoomFields;
use App\Services\Rooms\RoomWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('rooms', Room::DEFAULT_ICON, scope: PermissionScope::Organization)]
final readonly class RoomController
{
    public function __construct(private RoomAccess $access, private RoomDirectory $directory, private RoomWriter $writer, private InventoryMedia $media) {}

    #[Permission(PermissionNames::ROOMS_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        return Inertia::render('rooms/Index', $this->directory->index($request, $this->access->resolve($request, $organization)));
    }

    public function show(Request $request, int $organization, int $room): Response
    {
        return Inertia::render('rooms/Show', $this->directory->show($request, $this->access->resolve($request, $organization), $room));
    }

    #[Permission(PermissionNames::ROOMS_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        $room = $this->save($request, $organization);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('room.created')]);

        return to_route('rooms.show', [$organization, $room->id]);
    }

    #[Permission(PermissionNames::ROOMS_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $room): RedirectResponse
    {
        $row = $this->save($request, $organization, $room);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('room.updated')]);

        $detail = route('rooms.show', [$organization, $row->id]);
        $index = route('rooms.organization', $organization);

        return EditReturn::to($request, $request->boolean('detail') ? $detail : $index, [$detail, $index, route('rooms.index')]);
    }

    #[Permission(PermissionNames::ROOMS_DELETE, scope: PermissionScope::Organization)]
    public function destroy(Request $request, int $organization, int $room): RedirectResponse
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $room);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('room.deleted')]);

        return to_route('rooms.organization', $organization);
    }

    public function image(Request $request, int $organization, int $room, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response(Room::query()->forOrganization($target)->findOrFail($room), $field);
    }

    private function save(Request $request, int $organization, ?int $room = null): Room
    {
        $target = $this->access->resolve($request, $organization, $room === null ? 'create' : 'edit');

        return $this->writer->save($target, RoomFields::input($request), $room);
    }
}
