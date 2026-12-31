<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Directories\DirectorySort;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\User;
use App\Services\SystemSettings\ReferenceDirectory;
use App\Services\SystemSettings\ReferenceWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final readonly class ReferenceController
{
    public function index(Request $request, ReferenceDirectory $directory): JsonResponse
    {
        $section = $this->section($request);
        $user = $this->authorize($request, $section);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::NAME_DATE)]]);
        $sort = DirectorySort::from($filters['sort'] ?? DirectorySort::NameAsc->value);
        $query = $directory->query($section, (string) ($filters['search'] ?? ''), $sort, withUnitType: false);
        $present = fn ($row) => EntityResource::present($row);
        $capabilities = $this->capabilities($user, $section);

        if (in_array($section, [SystemSettingsSection::Countries, SystemSettingsSection::Currencies, SystemSettingsSection::Units, SystemSettingsSection::UnitTypes], true)) {
            return response()->json(['data' => $query->get()->map($present)->values()->all(), 'capabilities' => $capabilities]);
        }

        $page = $query->paginate(ApiPagination::perPage())->withQueryString()->through($present);

        return response()->json([...ApiPagination::format($page), 'capabilities' => $capabilities]);
    }

    public function show(Request $request, int $record): JsonResponse
    {
        $section = $this->section($request);
        $user = $this->authorize($request, $section);
        $row = $section->model()::query()->findOrFail($record);

        return response()->json(['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->capabilities($user, $section)]);
    }

    public function storeIcon(Request $request, ReferenceWriter $writer): JsonResponse
    {
        $section = SystemSettingsSection::Icons;
        $user = $this->authorize($request, $section, 'create');
        $row = $writer->createIcon($this->input($request));

        return response()->json(['data' => EntityResource::present($row), 'capabilities' => $this->capabilities($user, $section)], 201);
    }

    public function update(Request $request, int $record, ReferenceWriter $writer): JsonResponse
    {
        $section = $this->section($request);
        $user = $this->authorize($request, $section, 'edit');
        $row = $writer->update($section, $record, $this->input($request), $user->hasGlobalPermission(SystemSettingsSection::UnitTypes->permission()));

        return response()->json(['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->capabilities($user, $section)]);
    }

    public function destroy(Request $request, int $record, ReferenceWriter $writer): Response
    {
        $section = $this->section($request);
        $this->authorize($request, $section, 'delete');
        $writer->delete($section, $record);

        return response()->noContent();
    }

    /** @return array<string,mixed> */
    private function input(Request $request): array
    {
        return ['values' => $request->except('translations'), ...$request->only('translations')];
    }

    private function section(Request $request): SystemSettingsSection
    {
        return SystemSettingsSection::from($request->route('section'));
    }

    /** @return array<string,bool> */
    private function capabilities(User $user, SystemSettingsSection $section): array
    {
        $permissions = $user->globalPermissionSet();

        return [
            'canCreate' => $section === SystemSettingsSection::Icons && $permissions->allows($section->permission('create')),
            'canEdit' => $permissions->allows($section->permission('edit')),
            'canDelete' => $permissions->allows($section->permission('delete')),
            ...($section === SystemSettingsSection::Units ? ['canChangeType' => $permissions->allows($section->permission('edit')) && $permissions->allows(SystemSettingsSection::UnitTypes->permission())] : []),
        ];
    }

    private function authorize(Request $request, SystemSettingsSection $section, string $action = 'view'): User
    {
        abort_if(! $section->isReference(), 404);
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission($section->permission()) && ($action === 'view' || $user->hasGlobalPermission($section->permission($action))), 403);

        return $user;
    }
}
