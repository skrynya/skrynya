<?php

namespace App\Http\Controllers\Stickers;

use App\Authorization\PermissionNames;
use App\Models\Items\SerialNumber;
use App\Services\Stickers\PrintTemplateDirectory;
use App\Services\Stickers\StickerAccess;
use App\Services\Stickers\StickerEntityReader;
use App\Services\Stickers\StickerPreparation;
use App\Services\Stickers\StickerTypes;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StickerController
{
    public function __construct(private StickerAccess $access, private StickerEntityReader $entities, private PrintTemplateDirectory $templates, private StickerPreparation $preparation) {}

    public function index(Request $request, ?int $organization = null): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('stickers/Index', ['organization' => ['id' => $org->id, 'name' => $org->translated_name], 'types' => StickerTypes::visible($permissions), 'palette' => StickerPaletteSettings::effective($org), 'templates' => $this->templates->available($org, $permissions), 'canViewTemplates' => $permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW)]);
    }

    public function search(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        $data = StickerPreparation::searchInput($request);

        return response()->json(['data' => $this->entities->search($org, $permissions, $data['type'] ?? null, trim($data['search'] ?? ''))])->header('Cache-Control', 'private, no-store');
    }

    public function prepare(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        $data = $request->validate(StickerPreparation::selectionRules());

        return response()->json($this->preparation->prepare($org, $permissions, $data))->header('Cache-Control', 'private, no-store');
    }

    public function serial(Request $request, int $organization, int $serial): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        abort_unless(StickerTypes::allowed('serial_number', $permissions), 403);
        $row = SerialNumber::query()->forOrganization($org)->findOrFail($serial);

        $before = SerialNumber::query()->forOrganization($org)->where('item_id', $row->item_id)
            ->where(fn ($q) => $q->where('serial_number', '<', $row->serial_number)->orWhere(fn ($q) => $q->where('serial_number', $row->serial_number)->where('id', '<', $row->id)))->count();
        $page = intdiv($before, 24) + 1;

        return to_route('items.show', ['organization' => $organization, 'item' => $row->item_id, 'section' => 'serials', 'serial' => $row->id, ...($page > 1 ? ['serial_page' => $page] : [])]);
    }
}
