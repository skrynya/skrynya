<?php

namespace App\Http\Controllers\SystemSettings;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Enums\Directories\DirectorySort;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Controllers\Controller;
use App\Http\Responses\EditReturn;
use App\Models\User;
use App\Services\SystemSettings\ReferenceDirectory;
use App\Services\SystemSettings\ReferenceFields;
use App\Services\SystemSettings\ReferenceWriter;
use App\Services\SystemSettings\SystemSettingsNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('countries', 'flag', scope: PermissionScope::Global)]
#[PermissionGroup('currencies', 'coins', scope: PermissionScope::Global)]
#[PermissionGroup('units_of_measurement', 'ruler', scope: PermissionScope::Global)]
#[PermissionGroup('unit_of_measurement_types', 'ruler', scope: PermissionScope::Global)]
#[PermissionGroup('icons', 'image', scope: PermissionScope::Global)]
final class ReferenceController extends Controller
{
    #[Permission(PermissionNames::COUNTRIES_VIEW, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::CURRENCIES_VIEW, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNITS_OF_MEASUREMENT_VIEW, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNIT_OF_MEASUREMENT_TYPES_VIEW, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::ICONS_VIEW, scope: PermissionScope::Global)]
    public function index(Request $request, SystemSettingsSection $section, ReferenceDirectory $directory, SystemSettingsNavigation $navigation, ReferenceFields $fields): Response
    {
        $user = $this->authorizeSection($request, $section);
        $filters = $this->filters($request);
        $sort = DirectorySort::from($filters['sort']);
        $permissions = $user->globalPermissionSet();
        $canEdit = $permissions->allows($section->permission('edit'));
        $canCreate = $section === SystemSettingsSection::Icons && $permissions->allows($section->permission('create'));
        $canDelete = $permissions->allows($section->permission('delete'));
        $canSelectUnitType = $canEdit && $section === SystemSettingsSection::Units && $permissions->allows(SystemSettingsSection::UnitTypes->permission());

        return Inertia::render('system-settings/Catalog', [
            'tabs' => $navigation->tabs($user),
            'section' => $section->value,
            ...$filters,
            'rows' => $directory->read($section, $filters['search'], $sort, $canEdit, $canSelectUnitType),
            'canCreate' => $canCreate,
            'createSchema' => $canCreate ? $fields->schema($section, false, FormMode::Create) : null,
            'canEdit' => $canEdit,
            'canDelete' => $canDelete,
            'deleteDialog' => $canDelete ? DeleteConfirmation::forModel($section->model())?->toArray() : null,
            'editSchema' => $canEdit ? $fields->schema($section, $canSelectUnitType) : null,
            'iconCopy' => $canEdit || $canCreate ? __('onboarding_preview.icon_picker') : null,
        ]);
    }

    #[Permission(PermissionNames::ICONS_CREATE, scope: PermissionScope::Global)]
    public function storeIcon(Request $request, ReferenceWriter $writer): RedirectResponse
    {
        $section = SystemSettingsSection::Icons;
        $this->authorizeSection($request, $section, 'create');
        $filters = $this->filters($request);
        $writer->createIcon($request->only(['values', 'translations']));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.record_saved')]);

        return to_route('system-settings.catalog', ['section' => $section->value, ...$filters]);
    }

    #[Permission(PermissionNames::COUNTRIES_EDIT, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::CURRENCIES_EDIT, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNITS_OF_MEASUREMENT_EDIT, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNIT_OF_MEASUREMENT_TYPES_EDIT, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::ICONS_EDIT, scope: PermissionScope::Global)]
    public function update(Request $request, SystemSettingsSection $section, int $record, ReferenceWriter $writer): RedirectResponse
    {
        $user = $this->authorizeSection($request, $section, 'edit');
        $filters = $this->filters($request);
        $writer->update($section, $record, $request->only(['values', 'translations']), $user->hasGlobalPermission(SystemSettingsSection::UnitTypes->permission()));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.record_saved')]);

        return EditReturn::to($request, route('system-settings.catalog', ['section' => $section->value, ...$filters]));
    }

    #[Permission(PermissionNames::COUNTRIES_DELETE, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::CURRENCIES_DELETE, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNITS_OF_MEASUREMENT_DELETE, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::UNIT_OF_MEASUREMENT_TYPES_DELETE, scope: PermissionScope::Global)]
    #[Permission(PermissionNames::ICONS_DELETE, scope: PermissionScope::Global)]
    public function destroy(Request $request, SystemSettingsSection $section, int $record, ReferenceWriter $writer): RedirectResponse
    {
        $this->authorizeSection($request, $section, 'delete');
        $filters = $this->filters($request);
        $writer->delete($section, $record);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.record_deleted')]);

        return to_route('system-settings.catalog', ['section' => $section->value, ...$filters]);
    }

    private function authorizeSection(Request $request, SystemSettingsSection $section, string $action = 'view'): User
    {
        abort_if(! $section->isReference(), 404);
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission($section->permission()) && ($action === 'view' || $user->hasGlobalPermission($section->permission($action))), 403);

        return $user;
    }

    /** @return array{search: string, sort: string} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::NAME_DATE)],
        ]);

        return [
            'search' => (string) ($data['search'] ?? ''),
            'sort' => (string) ($data['sort'] ?? DirectorySort::NameAsc->value),
        ];
    }
}
