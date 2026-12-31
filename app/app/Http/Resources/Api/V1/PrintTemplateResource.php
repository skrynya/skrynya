<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Stickers\PrintTemplate;
use App\Services\Stickers\PrintTemplateDirectory;
use Illuminate\Http\Request;

/** @mixin PrintTemplate */
final class PrintTemplateResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        $row = PrintTemplateDirectory::row($this->resource);
        if (is_array($row['options'])) {
            foreach (['accent_colors', 'visible_fields'] as $map) {
                if (array_key_exists($map, $row['options'])) {
                    $row['options'][$map] = (object) $row['options'][$map];
                }
            }
            foreach (['show_ean', 'show_image', 'auto_fill_sheet'] as $flag) {
                if (array_key_exists($flag, $row['options'])) {
                    $row['options'][$flag] = (bool) $row['options'][$flag];
                }
            }
        }
        $row['items_config'] = array_map(fn (array $part) => [...$part, 'copies' => (int) ($part['copies'] ?? 1)], $row['items_config']);

        return $row;
    }
}
