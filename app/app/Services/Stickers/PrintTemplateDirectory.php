<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Stickers\PrintTemplate;
use App\Settings\StickerPaletteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\Organizations\Models\Organization;

final class PrintTemplateDirectory
{
    public static function row(PrintTemplate $row): array
    {
        return [
            'id' => $row->id, 'name' => $row->translated_name, 'description' => $row->translated_description,
            'entity_types' => $row->entity_types ?: ['all'],
            'printer_type' => $row->printer_type, 'sheet_template' => $row->sheet_template, 'thermal_roll_size' => $row->thermal_roll_size,
            'color_schema' => $row->color_schema, 'barcode_type' => $row->barcode_type, 'options' => $row->options ?: (object) [],
            'items_config' => $row->items_config, 'is_default' => $row->is_default, 'is_system' => $row->is_system,
        ];
    }

    public function index(Request $request, Organization $org, PermissionSet $permissions): array
    {
        [$query, $filters] = $this->query($request, $org);

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name],
            'palette' => StickerPaletteSettings::effective($org),
            'templates' => $query->paginate(12)->withQueryString()->through(self::row(...)),
            'filters' => $filters,
            'canCreate' => $permissions->allows(PermissionNames::PRINT_TEMPLATES_CREATE),
            'canEdit' => $permissions->allows(PermissionNames::PRINT_TEMPLATES_EDIT),
            'canDelete' => $permissions->allows(PermissionNames::PRINT_TEMPLATES_DELETE),
        ];
    }

    /** @return array{Builder<PrintTemplate>, array<string, mixed>} */
    public function query(Request $request, Organization $org): array
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'entity_type' => ['nullable', 'in:all,'.implode(',', array_keys(StickerTypes::MODELS))], 'printer_type' => ['nullable', 'in:standard,thermal']]);
        $search = trim($data['search'] ?? '');
        $entity = $data['entity_type'] ?? null;
        $printer = $data['printer_type'] ?? null;
        $query = PrintTemplate::query()->forOrganization($org)->forEntityType($entity)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereLike('name', SearchPattern::containsLiteral($search), caseSensitive: false)->orWhereLike('description', SearchPattern::containsLiteral($search), caseSensitive: false)))
            ->when($printer !== null, fn ($q) => $q->where('extra->printer_type', $printer));

        return [$query->orderByDesc('is_default')->orderBy('name')->orderBy('id'), ['search' => $search, 'entity_type' => $entity, 'printer_type' => $printer]];
    }

    public function available(Organization $org, PermissionSet $permissions): array
    {
        if (! $permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW)) {
            return [];
        }

        return PrintTemplate::query()->forOrganization($org)->orderByDesc('is_default')->orderBy('name')->orderBy('id')->get()->map(self::row(...))->all();
    }
}
