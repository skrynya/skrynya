<?php

namespace App\Http\Controllers\Floor;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\Floor\Floor;
use App\Services\Floors\FloorAccess;
use App\Services\Floors\FloorDirectory;
use App\Services\Floors\FloorWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('floors', 'layout-grid', scope: PermissionScope::Organization)]
final readonly class FloorController
{
    public function __construct(private FloorAccess $access, private FloorDirectory $directory, private FloorWriter $writer, private InventoryMedia $media) {}

    #[Permission(PermissionNames::FLOORS_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        return Inertia::render('floors/Index', $this->directory->index($request, $this->access->resolve($request, $organization)));
    }

    public function show(Request $request, int $organization, int $floor): Response
    {
        return Inertia::render('floors/Show', $this->directory->show($request, $this->access->resolve($request, $organization), $floor));
    }

    #[Permission(PermissionNames::FLOORS_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        $floor = $this->writer->save($this->access->resolve($request, $organization, 'create'), $request->only(['location_id', 'floor_number', 'display_label', 'image', 'image_header', 'translations']));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('floor.created')]);

        return to_route('floors.show', [$organization, $floor->id]);
    }

    #[Permission(PermissionNames::FLOORS_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $floor): RedirectResponse
    {
        $row = $this->writer->save($this->access->resolve($request, $organization, 'edit'), $request->only(['location_id', 'floor_number', 'display_label', 'image', 'image_header', 'translations']), $floor);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('floor.updated')]);

        $detail = route('floors.show', [$organization, $row->id]);
        $index = route('floors.organization', $organization);

        return EditReturn::to($request, $request->boolean('detail') ? $detail : $index, [$detail, $index, route('floors.index')]);
    }

    #[Permission(PermissionNames::FLOORS_DELETE, scope: PermissionScope::Organization)]
    public function destroy(Request $request, int $organization, int $floor): RedirectResponse
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $floor);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('floor.deleted')]);

        return to_route('floors.organization', $organization);
    }

    public function image(Request $request, int $organization, int $floor, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response(Floor::query()->forOrganization($target)->findOrFail($floor), $field);
    }
}
