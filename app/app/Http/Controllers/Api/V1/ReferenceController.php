<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SystemSettings\ReferenceSort;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\User;
use App\Services\SystemSettings\ReferenceDirectory;
use App\Services\SystemSettings\ReferenceFields;
use App\Services\SystemSettings\ReferenceWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;

final class ReferenceController
{
    public function index(Request $request, SystemSettingsSection $section, ReferenceDirectory $directory, ReferenceFields $fields): JsonResponse
    {
        $user = $this->authorize($request, $section);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(ReferenceSort::class)]]);
        $canEdit = $user->hasGlobalPermission($section->permission('edit'));
        $canCreate = $section === SystemSettingsSection::Icons && $user->hasGlobalPermission($section->permission('create'));
        $canSelect = $canEdit && $section === SystemSettingsSection::Units && $user->hasGlobalPermission(SystemSettingsSection::UnitTypes->permission());
        $sort = ReferenceSort::from($filters['sort'] ?? ReferenceSort::NameAsc->value);

        return response()->json([
            'rows' => $directory->read($section, (string) ($filters['search'] ?? ''), $sort, $canEdit, $canSelect),
            'canEdit' => $canEdit, 'canCreate' => $canCreate, 'canDelete' => $user->hasGlobalPermission($section->permission('delete')),
            'editSchema' => $canEdit ? $fields->schema($section, $canSelect) : null,
            'createSchema' => $canCreate ? $fields->schema($section, false, FormMode::Create) : null,
        ]);
    }

    public function storeIcon(Request $request, ReferenceWriter $writer): Response
    {
        $this->authorize($request, SystemSettingsSection::Icons, 'create');
        $writer->createIcon($request->only(['values', 'translations']));

        return response()->noContent();
    }

    public function update(Request $request, SystemSettingsSection $section, int $record, ReferenceWriter $writer): Response
    {
        $user = $this->authorize($request, $section, 'edit');
        $writer->update($section, $record, $request->only(['values', 'translations']), $user->hasGlobalPermission(SystemSettingsSection::UnitTypes->permission()));

        return response()->noContent();
    }

    public function destroy(Request $request, SystemSettingsSection $section, int $record, ReferenceWriter $writer): Response
    {
        $this->authorize($request, $section, 'delete');
        $writer->delete($section, $record);

        return response()->noContent();
    }

    private function authorize(Request $request, SystemSettingsSection $section, string $action = 'view'): User
    {
        abort_if($section === SystemSettingsSection::Appearance, 404);
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission($section->permission()) && ($action === 'view' || $user->hasGlobalPermission($section->permission($action))), 403);

        return $user;
    }
}
