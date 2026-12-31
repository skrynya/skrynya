<?php

namespace App\Http\Controllers\Vehicle;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use App\Services\Vehicles\VehicleAccess;
use App\Services\Vehicles\VehicleDirectory;
use App\Services\Vehicles\VehicleFields;
use App\Services\Vehicles\VehicleGallery;
use App\Services\Vehicles\VehicleWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('vehicles', 'car', scope: PermissionScope::Organization)]
final readonly class VehicleController
{
    public function __construct(private VehicleAccess $access, private VehicleDirectory $directory, private VehicleWriter $writer, private InventoryMedia $media) {}

    #[Permission(PermissionNames::VEHICLES_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('vehicles/Index', $this->directory->index($request, $org, $permissions));
    }

    public function show(Request $request, int $organization, int $vehicle): Response
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('vehicles/Show', $this->directory->show($request, $org, $permissions, $vehicle));
    }

    #[Permission(PermissionNames::VEHICLES_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, 'create');
        $row = $this->writer->save($org, $permissions, VehicleFields::input($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('vehicle.created')]);

        return to_route('vehicles.show', [$organization, $row->id]);
    }

    #[Permission(PermissionNames::VEHICLES_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $vehicle): RedirectResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($org, $permissions, VehicleFields::input($request), $vehicle);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('vehicle.updated')]);
        $show = route('vehicles.show', [$organization, $vehicle]);
        $index = route('vehicles.organization', $organization);

        return EditReturn::to($request, $request->boolean('detail') ? $show : $index, [$show, $index, route('vehicles.index')]);
    }

    public function galleryImage(Request $request, int $organization, int $vehicle, string $image, VehicleGallery $gallery): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $gallery->response(Vehicle::query()->forOrganization($org)->findOrFail($vehicle), $image);
    }

    public function image(Request $request, int $organization, int $vehicle, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $this->media->response(Vehicle::query()->forOrganization($org)->findOrFail($vehicle), $field);
    }
}
