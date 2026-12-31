<?php

namespace App\Http\Controllers\Organizations;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\ShowOrganizationRequest;
use App\Http\Requests\Organizations\StoreOrganizationRequest;
use App\Http\Requests\Organizations\UpdateOrganizationRequest;
use App\Http\Responses\EditReturn;
use App\Models\User;
use App\Services\Organizations\OrganizationDirectory;
use App\Services\Organizations\OrganizationForm;
use App\Services\Organizations\OrganizationPage;
use App\Services\Organizations\OrganizationWriter;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('organizations', 'building-2', scope: PermissionScope::Global)]
final class OrganizationController extends Controller
{
    #[Permission(PermissionNames::ORGANIZATIONS_VIEW, scope: PermissionScope::Global)]
    public function index(Request $request, OrganizationDirectory $directory, OrganizationForm $form): Response
    {
        Gate::authorize('viewAny', Organization::class);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $canCreate = Gate::allows('create', Organization::class);
        $canEdit = $request->user()?->hasGlobalPermission(PermissionNames::ORGANIZATIONS_EDIT) ?? false;

        return Inertia::render('organizations/Index', [
            'organizations' => $directory->paginate((string) ($data['search'] ?? '')),
            'filters' => ['search' => $data['search'] ?? ''],
            'canCreate' => $canCreate,
            'canEdit' => $canEdit,
            'formSchemas' => [
                'create' => $canCreate ? $form->schema(FormMode::Create) : null,
                'edit' => $canEdit ? $form->schema(FormMode::Edit) : null,
            ],
            'copy' => __('organizations'),
            'iconCopy' => __('onboarding_preview.icon_picker'),
        ]);
    }

    #[Permission(PermissionNames::ROLES_VIEW, scope: PermissionScope::Organization)]
    public function show(ShowOrganizationRequest $request, Organization $organization, OrganizationPage $page, OrganizationForm $form): Response
    {
        $data = $page->read($organization, $request->viewer(), $request->tab(), $request->search());

        return Inertia::render('organizations/Show', [
            ...$data,
            'printPalette' => StickerPaletteSettings::organizationEditor($organization),
            'formSchemas' => [
                'create' => null,
                'edit' => $data['canEdit'] ? $form->schema(FormMode::Edit) : null,
            ],
            'copy' => __('organizations'),
            'iconCopy' => __('onboarding_preview.icon_picker'),
        ]);
    }

    #[Permission(PermissionNames::ORGANIZATIONS_CREATE, scope: PermissionScope::Global)]
    public function store(StoreOrganizationRequest $request, OrganizationWriter $writer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $writer->create($user, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('organizations.created')]);

        return to_route('organizations.index');
    }

    public function updatePrintPalette(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);
        $data = $request->validate(StickerPaletteSettings::rules());
        StickerPaletteSettings::setOrganization($organization, $data['accent_colors']);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('organizations.updated')]);

        return to_route('organizations.show', $organization);
    }

    #[Permission(PermissionNames::ORGANIZATIONS_EDIT, scope: PermissionScope::Global)]
    public function update(UpdateOrganizationRequest $request, Organization $organization, OrganizationWriter $writer): RedirectResponse
    {
        $writer->update($organization, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('organizations.updated')]);

        $detail = route('organizations.show', $organization);
        $index = route('organizations.index');

        return EditReturn::to($request, $request->boolean('detail') ? $detail : $index, [$detail, $index]);
    }
}
