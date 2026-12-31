<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\PermissionNames;
use App\Http\Responses\ApiPagination;
use App\Models\Stickers\PrintTemplate;
use App\Services\Stickers\PrintTemplateDirectory;
use App\Services\Stickers\StickerAccess;
use App\Services\Stickers\StickerEntityReader;
use App\Services\Stickers\StickerPdfJob;
use App\Services\Stickers\StickerPreparation;
use App\Services\Stickers\StickerTypes;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class StickerController
{
    public function __construct(
        private StickerAccess $access,
        private StickerEntityReader $entities,
        private PrintTemplateDirectory $templates,
        private StickerPreparation $preparation,
    ) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return response()->json([
            'data' => ['types' => StickerTypes::visible($permissions), 'palette' => StickerPaletteSettings::effective($org)],
            'capabilities' => ['canViewTemplates' => $permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW)],
        ]);
    }

    public function templates(Request $request, int $organization): JsonResponse
    {
        [$org] = $this->access->resolve($request, $organization, templates: true);
        [$query] = $this->templates->query($request, $org);
        $page = $query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (PrintTemplate $template) => $template->toResource()->resolve($request));

        return response()->json(ApiPagination::format($page));
    }

    public function template(Request $request, int $organization, int $template): JsonResponse
    {
        [$org] = $this->access->resolve($request, $organization, templates: true);
        $row = PrintTemplate::query()->forOrganization($org)->findOrFail($template);

        return response()->json(['data' => $row->toResource()->resolve($request)]);
    }

    public function search(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        $data = StickerPreparation::searchInput($request);
        $rows = $this->entities->search($org, $permissions, $data['type'] ?? null, trim($data['search'] ?? ''), api: true);

        return response()->json(['data' => array_map(self::summary(...), $rows)]);
    }

    public function prepare(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        $data = $request->validate(StickerPreparation::selectionRules());
        $prepared = $this->preparation->prepare($org, $permissions, $data, api: true);

        return response()->json(['data' => array_map(fn (array $row) => [
            ...self::summary($row), 'entity' => $row['entity'], 'qr_svg' => $prepared['qr'][$row['url']]['svg'],
        ], $prepared['data'])]);
    }

    public function pdf(Request $request, int $organization, StickerPdfJob $pdf): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return response($pdf->render($request, $org, $permissions), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="stickers.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    private static function summary(array $row): array
    {
        return [
            'id' => $row['id'], 'type' => $row['type'], 'title' => $row['title'],
            'code' => $row['code'], 'url' => $row['url'], 'image' => $row['image'], 'parent_info' => $row['parentInfo'],
        ];
    }
}
