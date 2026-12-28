<?php

namespace App\Http\Controllers\Location;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Services\Floors\FloorWriter;
use App\Services\Inventory\InventoryMedia;
use App\Services\Locations\LocationAccess;
use App\Services\Locations\LocationDirectory;
use App\Services\Locations\LocationWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('locations', 'map-pin', scope: PermissionScope::Organization)]
final readonly class LocationController
{
    public function __construct(private LocationAccess $access, private LocationDirectory $directory, private LocationWriter $writer, private InventoryMedia $media) {}

    #[Permission(PermissionNames::LOCATIONS_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        return Inertia::render('locations/Index', $this->directory->index($request, $this->access->resolve($request, $organization)));
    }

    public function show(Request $request, int $organization, int $location): Response
    {
        return Inertia::render('locations/Show', $this->directory->show($request, $this->access->resolve($request, $organization), $location));
    }

    #[Permission(PermissionNames::LOCATIONS_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        $target = $this->access->resolve($request, $organization, 'create');
        $this->writer->save($target, $request->only(['values', 'translations']));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('location.created')]);

        return to_route('locations.organization', $organization);
    }

    #[Permission(PermissionNames::LOCATIONS_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $location): RedirectResponse
    {
        $target = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($target, $request->only(['values', 'translations']), $location);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('location.updated')]);

        $detail = route('locations.show', [$organization, $location]);
        $index = route('locations.organization', $organization);

        return EditReturn::to($request, $request->boolean('detail') ? $detail : $index, [$detail, $index, route('locations.index')]);
    }

    #[Permission(PermissionNames::LOCATIONS_DELETE, scope: PermissionScope::Organization)]
    public function destroy(Request $request, int $organization, int $location): RedirectResponse
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $location);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('location.deleted')]);

        return to_route('locations.organization', $organization);
    }

    public function storeFloor(Request $request, int $organization, int $location, FloorWriter $writer): RedirectResponse
    {
        $target = $this->access->resolve($request, $organization);
        $caps = $this->directory->capabilities($request->user(), $target);
        abort_unless($caps['canCreateFloor'], 403);
        $writer->create($target, $location, $request->only(['floor_number', 'display_label', 'image', 'image_header', 'translations']));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('location.floor_created')]);

        return to_route('locations.show', [$organization, $location]);
    }

    public function image(Request $request, int $organization, int $location, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response($this->access->find($target, $location), $field);
    }
}
