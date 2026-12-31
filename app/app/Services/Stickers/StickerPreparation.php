<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionSet;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class StickerPreparation
{
    public function __construct(private StickerEntityReader $entities, private StickerQrCode $qr, private InventoryMedia $media) {}

    /** @return array<array-key,mixed> */
    public static function searchInput(Request $request): array
    {
        return $request->validate([
            'type' => ['nullable', Rule::in(['all', ...array_keys(StickerTypes::MODELS)])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
    }

    /** @return array<string,mixed> */
    public static function selectionRules(bool $copies = false): array
    {
        return [
            'records' => ['required', 'array', 'list', 'min:1', 'max:40'],
            'records.*' => ['required', $copies ? 'array:type,id,copies' : 'array:type,id'],
            'records.*.type' => ['required', Rule::in(array_keys(StickerTypes::MODELS))],
            'records.*.id' => ['required', new ShortflakeId],
            ...($copies ? ['records.*.copies' => ['sometimes', 'integer', 'between:1,99']] : []),
            'include_logo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<array-key,mixed>
     */
    public function prepare(Organization $org, PermissionSet $permissions, array $data, bool $api = false, bool $embedImages = false): array
    {
        $images = new StickerMedia($this->media, $api, $embedImages);
        $rows = $this->entities->resolve($org, $permissions, $data['records'], $api, $images);
        $qr = [];
        foreach ($rows as $row) {
            $qr[$row['url']] ??= $this->qr->render($org, $row['url'], includeLogo: (bool) ($data['include_logo'] ?? true));
        }

        return ['data' => $rows, 'qr' => $qr, ...($embedImages ? ['images' => $images->embedded()] : [])];
    }
}
