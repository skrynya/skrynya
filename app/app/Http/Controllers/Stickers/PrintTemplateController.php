<?php

namespace App\Http\Controllers\Stickers;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Locations\LocationAccess;
use App\Services\Stickers\PrintTemplateDirectory;
use App\Services\Stickers\PrintTemplateWriter;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('print_templates', 'printer', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PRINT_TEMPLATES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PRINT_TEMPLATES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PRINT_TEMPLATES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PRINT_TEMPLATES_DELETE, scope: PermissionScope::Organization)]
final readonly class PrintTemplateController
{
    public function __construct(private LocationAccess $access, private PrintTemplateDirectory $directory, private PrintTemplateWriter $writer) {}

    public function index(Request $request, ?int $organization = null): Response
    {
        [$org, $permissions] = $this->resolve($request, $organization);

        return Inertia::render('print-templates/Index', $this->directory->index($request, $org, $permissions));
    }

    public function store(Request $request, int $organization): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_CREATE);
        $this->writer->save($org, $request->all());

        return to_route('print-templates.organization', $organization);
    }

    public function update(Request $request, int $organization, int $template): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_EDIT);
        $this->writer->save($org, $request->all(), $template);

        return to_route('print-templates.organization', $organization);
    }

    public function updatePalette(Request $request, int $organization, int $template): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_EDIT);
        $data = $request->validate(StickerPaletteSettings::rules());
        $this->writer->updatePalette($org, $template, $data['accent_colors']);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.saved')]);

        return to_route('print-templates.organization', $organization);
    }

    public function duplicate(Request $request, int $organization, int $template): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_CREATE);
        $this->writer->duplicate($org, $template);

        return to_route('print-templates.organization', $organization);
    }

    public function makeDefault(Request $request, int $organization, int $template): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_EDIT);
        $this->writer->makeDefault($org, $template);

        return to_route('print-templates.organization', $organization);
    }

    public function destroy(Request $request, int $organization, int $template): RedirectResponse
    {
        [$org] = $this->resolve($request, $organization, PermissionNames::PRINT_TEMPLATES_DELETE);
        $this->writer->delete($org, $template);

        return to_route('print-templates.organization', $organization);
    }

    /** @return array{Organization, PermissionSet} */
    private function resolve(Request $request, ?int $organization, string $ability = PermissionNames::PRINT_TEMPLATES_VIEW): array
    {
        $org = $this->access->resolveOrganization($request, $organization);
        $permissions = $request->user()->organizationPermissionSet($org);
        abort_unless($permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW, $ability), 403);
        abort_if($request->has('organization_id') && (string) $request->input('organization_id') !== (string) $org->id, 409);

        return [$org, $permissions];
    }
}
