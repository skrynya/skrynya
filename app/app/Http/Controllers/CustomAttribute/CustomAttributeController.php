<?php

namespace App\Http\Controllers\CustomAttribute;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Services\CustomAttributes\AttributeAccess;
use App\Services\CustomAttributes\AttributeDirectory;
use App\Services\CustomAttributes\AttributeWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('custom_attributes', 'settings', scope: PermissionScope::Organization)]
final readonly class CustomAttributeController
{
    public function __construct(private AttributeAccess $access, private AttributeDirectory $directory, private AttributeWriter $writer) {}

    #[Permission(PermissionNames::CUSTOM_ATTRIBUTES_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('custom-attributes/Index', $this->directory->index($request, $org, $permissions));
    }

    #[Permission(PermissionNames::CUSTOM_ATTRIBUTES_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'create');
        $this->writer->save($org, $permissions, $request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('custom_attribute.created')]);

        return to_route('custom-attributes.organization', $organization);
    }

    #[Permission(PermissionNames::CUSTOM_ATTRIBUTES_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $attribute): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($org, $permissions, $request->all(), $attribute);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('custom_attribute.updated')]);

        return EditReturn::to($request, route('custom-attributes.organization', $organization), [route('custom-attributes.index')]);
    }

    #[Permission(PermissionNames::CUSTOM_ATTRIBUTES_DELETE, scope: PermissionScope::Organization)]
    public function destroy(Request $request, int $organization, int $attribute): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'delete');
        $this->writer->delete($org, $attribute);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('custom_attribute.deleted')]);

        return to_route('custom-attributes.organization', $organization);
    }
}
