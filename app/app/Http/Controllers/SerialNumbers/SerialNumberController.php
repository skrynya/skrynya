<?php

namespace App\Http\Controllers\SerialNumbers;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\BulkOperations\BulkEntity;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemAttributeValues;
use App\Services\SerialNumbers\SerialAccess;
use App\Services\SerialNumbers\SerialDirectory;
use App\Services\SerialNumbers\SerialWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('serial_numbers', 'scan-line', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_DELETE, scope: PermissionScope::Organization)]
final readonly class SerialNumberController
{
    public function __construct(private SerialAccess $access, private SerialDirectory $directory, private SerialWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request): Response
    {
        [$org, $permissions] = $this->access->resolve($request);

        return Inertia::render('serial-numbers/Index', [...$this->directory->index($request, $org, $permissions), 'bulkFields' => BulkEntity::Serials->fields()]);
    }

    public function show(Request $request, int $organization, int $serial): Response
    {
        [$org, $permissions] = $this->access->resolve($request);

        return Inertia::render('serial-numbers/Show', $this->directory->detail($org, $permissions, $serial));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->write($request);
    }

    public function update(Request $request, int $organization, int $serial): RedirectResponse
    {
        return $this->write($request, $serial);
    }

    private function write(Request $request, ?int $id = null): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $id === null ? 'create' : 'edit');
        try {
            $row = $this->writer->save($org, $permissions, ItemAttributeValues::fromWeb($request->all()), $id);
        } catch (ValidationException $error) {
            $errors = [];
            foreach ($error->errors() as $key => $messages) {
                $errors[str_starts_with($key, 'attributes.') ? ItemAttributeValues::PREFIX.substr($key, 11) : $key] = $messages;
            }
            throw ValidationException::withMessages($errors);
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => __($id === null ? 'serial_number.created' : 'serial_number.updated')]);

        return to_route('serial-numbers.show', [$org->id, $row->id]);
    }

    public function destroy(Request $request, int $organization, int $serial): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, $permissions, $serial);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('serial_number.deleted')]);

        return to_route('serial-numbers.organization', $org->id);
    }

    public function image(Request $request, int $organization, int $serial, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $this->media->response($this->directory->record($org, $serial), $field);
    }
}
