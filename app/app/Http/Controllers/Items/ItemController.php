<?php

namespace App\Http\Controllers\Items;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Http\Responses\EditReturn;
use App\Models\Storage\Shelf;
use App\Services\BulkOperations\BulkEntity;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemAccess;
use App\Services\Items\ItemAttributeValues;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemDirectory;
use App\Services\Items\ItemGallery;
use App\Services\Items\ItemQuickPlacement;
use App\Services\Items\ItemRoomPlacement;
use App\Services\Items\ItemSerialNumbers;
use App\Services\Items\ItemVariants;
use App\Services\Items\ItemWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('items', 'package', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEMS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEMS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEMS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEMS_DELETE, scope: PermissionScope::Organization)]
final readonly class ItemController
{
    public function __construct(private ItemAccess $access, private ItemDirectory $directory, private ItemWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request): Response
    {
        [$org, $permissions] = $this->access->resolve($request);

        return Inertia::render('items/Index', [...$this->directory->index($request, $org, $permissions), 'bulkFields' => BulkEntity::Items->fields()]);
    }

    public function show(Request $request): Response
    {
        [$org, $permissions] = $this->access->resolve($request);

        return Inertia::render('items/Show', $this->directory->detail($request, $org, $permissions, (int) $request->route('item')));
    }

    public function store(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        $this->write($org, $permissions, $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('item.created')]);

        return to_route('items.organization', $org->id);
    }

    public function update(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $this->write($org, $permissions, $request, $id);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('item.updated')]);

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]), [route('items.index'), route('items.organization', $org->id)]);
    }

    private function write(Organization $org, PermissionSet $permissions, Request $request, ?int $id = null): void
    {
        try {
            $this->writer->save($org, $permissions, ItemAttributeValues::fromWeb($request->all()), $id);
        } catch (ValidationException $error) {
            $errors = [];
            foreach ($error->errors() as $key => $messages) {
                $errors[str_starts_with($key, 'attributes.') ? ItemAttributeValues::PREFIX.substr($key, 11) : $key] = $messages;
            }
            throw ValidationException::withMessages($errors);
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        [$org] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, (int) $request->route('item'));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('item.deleted')]);

        return to_route('items.organization', $org->id);
    }

    public function saveVariantGroup(Request $request, ItemVariants $variants): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $variants->save($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function bundleChoices(Request $request, ItemBundles $bundles): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'mode' => ['nullable', 'in:virtual,physical']]);
        $item = $this->directory->record($org, (int) $request->route('item'));
        abort_unless($item->bundle_mode !== null, 404);

        return response()->json(['data' => $bundles->choices($org, $item, $data['search'] ?? null, $data['mode'] ?? null, $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT))]);
    }

    public function bundleSerialChoices(Request $request, ItemBundles $bundles): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
        $data = $request->validate(['component_id' => ['required', new ShortflakeId], 'search' => ['nullable', 'string', 'max:100']]);
        $item = $this->directory->record($org, (int) $request->route('item'));
        abort_unless($item->bundle_mode === 'physical', 404);

        return response()->json(['data' => $bundles->serialChoices($org, $item, (int) $data['component_id'], $data['search'] ?? null)]);
    }

    public function saveBundle(Request $request, ItemBundles $bundles): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $bundles->save($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function assembleBundle(Request $request, ItemBundles $bundles): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $bundles->assemble($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function disassembleBundle(Request $request, ItemBundles $bundles): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $bundles->disassemble($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function quickPlacementOptions(Request $request, ItemQuickPlacement $placement): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $data = $request->validate(['destination' => ['required', 'in:room,container,equipment,shelf'], 'destination_id' => ['nullable', new ShortflakeId]]);

        return response()->json(['data' => $placement->options($org, $permissions, (int) $request->route('item'), $data['destination'], isset($data['destination_id']) ? (int) $data['destination_id'] : null)]);
    }

    public function quickPlace(Request $request, ItemQuickPlacement $placement): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $placement->save($org, $permissions, (int) $request->route('item'), $request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('item.quick_placement_success')]);

        $allowed = [route('items.index')];
        if ($request->input('destination') === 'shelf') {
            $shelf = Shelf::query()->forOrganization($org)->with('equipmentSection')->findOrFail($request->integer('destination_id'));
            $allowed[] = route('equipments.shelves.show', ['organization' => $org->id, 'equipment' => $shelf->equipmentSection->equipment_id, 'shelf' => $shelf->id]);
        }

        return EditReturn::to($request, route('items.organization', $org->id), $allowed);
    }

    public function place(Request $request, ItemRoomPlacement $placements): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $placements->save($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function unplace(Request $request, ItemRoomPlacement $placements): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $placements->delete($org, $permissions, $id, (int) $request->route('placement'));

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function addSerial(Request $request, ItemSerialNumbers $serials): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $serials->add($org, $permissions, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function removeSerial(Request $request, ItemSerialNumbers $serials): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $serials->delete($org, $permissions, $id, (int) $request->route('serial'));

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function addGallery(Request $request, ItemGallery $gallery): RedirectResponse
    {
        [$org] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $gallery->add($org, $id, $request->all());

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function removeGallery(Request $request, ItemGallery $gallery): RedirectResponse
    {
        [$org] = $this->access->resolve($request, 'edit');
        $id = (int) $request->route('item');
        $gallery->delete($org, $id, $request->route('image'));

        return EditReturn::to($request, route('items.show', ['organization' => $org->id, 'item' => $id]));
    }

    public function galleryImage(Request $request, ItemGallery $gallery): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $gallery->response($this->directory->record($org, (int) $request->route('item')), $request->route('image'));
    }

    public function image(Request $request): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $this->media->response($this->directory->record($org, (int) $request->route('item')), $request->route('field'));
    }
}
