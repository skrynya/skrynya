<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Http\Responses\ApiPagination;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemAccess;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemDirectory;
use App\Services\Items\ItemGallery;
use App\Services\Items\ItemRoomPlacement;
use App\Services\Items\ItemSerialNumbers;
use App\Services\Items\ItemVariants;
use App\Services\Items\ItemWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ItemController
{
    public function __construct(private ItemAccess $access, private ItemDirectory $directory, private ItemWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json($this->directory->index($request, $org, $permissions, true));
    }

    public function show(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json($this->directory->detail($request, $org, $permissions, (int) $request->route('item'), true));
    }

    public function store(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        $item = $this->writer->save($org, $permissions, $request->all());

        return response()->json($this->directory->detail($request, $org, $permissions, $item->id, true), 201);
    }

    public function update(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $item = $this->writer->save($org, $permissions, $request->all(), (int) $request->route('item'));

        return response()->json($this->directory->detail($request, $org, $permissions, $item->id, true));
    }

    public function destroy(Request $request): Response
    {
        [$org] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, (int) $request->route('item'));

        return response()->noContent();
    }

    public function variantGroup(Request $request, ItemVariants $variants): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        abort_unless($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);

        return response()->json(['data' => $variants->detail($org, $this->directory->record($org, (int) $request->route('item')))]);
    }

    public function variantOptions(Request $request, ItemVariants $variants): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        abort_unless($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);
        $this->directory->record($org, (int) $request->route('item'));

        return response()->json(['groups' => $variants->groups($org), 'axes' => $variants->axes($org)]);
    }

    public function saveVariantGroup(Request $request, ItemVariants $variants): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $result = $variants->save($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->json(['data' => $result['group']]);
    }

    public function bundle(Request $request, ItemBundles $bundles): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json(['data' => $bundles->detail($org, $this->directory->record($org, (int) $request->route('item')), $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW))]);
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

    public function saveBundle(Request $request, ItemBundles $bundles): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $bundles->save($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->noContent();
    }

    public function assembleBundle(Request $request, ItemBundles $bundles): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $bundles->assemble($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->noContent();
    }

    public function disassembleBundle(Request $request, ItemBundles $bundles): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $bundles->disassemble($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->noContent();
    }

    public function rooms(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'rooms'), 403);
        $item = $this->directory->record($org, (int) $request->route('item'));
        $page = $item->rooms()->newPivotQuery()->orderBy('id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn ($room) => [
            'id' => $room->id, 'room_id' => $room->room_id, 'quantity' => (string) $room->quantity,
            ...($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW) ? ['serial_number_id' => $room->serial_number_id, 'bundle_instance_id' => $room->bundle_instance_id] : []),
        ]);

        return response()->json(ApiPagination::format($page));
    }

    public function place(Request $request, ItemRoomPlacement $service): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $service->save($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->noContent();
    }

    public function unplace(Request $request, ItemRoomPlacement $service): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $service->delete($org, $permissions, (int) $request->route('item'), (int) $request->route('placement'));

        return response()->noContent();
    }

    public function serials(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW), 403);
        $item = $this->directory->record($org, (int) $request->route('item'));
        $page = $item->serialNumbers()->orderBy('serial_number')->orderBy('id')->with('bundleInstance:id,bundle_item_id')->paginate(ApiPagination::perPage(), ['id', 'serial_number', 'status', 'bundle_instance_id'])->withQueryString()->through(fn ($number) => [
            'id' => $number->id, 'serial_number' => $number->serial_number, 'status' => $number->status->value, 'bundle_instance_id' => $number->bundle_instance_id, 'bundle_item_id' => $number->bundleInstance?->bundle_item_id,
        ]);

        return response()->json(ApiPagination::format($page));
    }

    public function addSerial(Request $request, ItemSerialNumbers $service): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $number = $service->add($org, $permissions, (int) $request->route('item'), $request->all());

        return response()->json(['data' => ['id' => $number->id, 'serial_number' => $number->serial_number, 'status' => $number->status->value]], 201);
    }

    public function removeSerial(Request $request, ItemSerialNumbers $service): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $service->delete($org, $permissions, (int) $request->route('item'), (int) $request->route('serial'));

        return response()->noContent();
    }

    public function gallery(Request $request, ItemGallery $gallery): JsonResponse
    {
        [$org] = $this->access->resolve($request);

        return response()->json(['data' => $gallery->urls($this->directory->record($org, (int) $request->route('item')), true)]);
    }

    public function addGallery(Request $request, ItemGallery $gallery): Response
    {
        [$org] = $this->access->resolve($request, 'edit');
        $gallery->add($org, (int) $request->route('item'), $request->all());

        return response()->noContent();
    }

    public function removeGallery(Request $request, ItemGallery $gallery): Response
    {
        [$org] = $this->access->resolve($request, 'edit');
        $gallery->delete($org, (int) $request->route('item'), $request->route('image'));

        return response()->noContent();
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
