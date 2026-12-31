<?php

namespace App\Services\Stickers;

use App\Settings\StickerPaletteSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class StickerPdfRequest
{
    private const OPTIONS = ['printer_type', 'sheet_template', 'thermal_roll_size', 'color_schema', 'accent_colors', 'barcode_type', 'show_ean', 'show_image', 'image_position', 'image_print_target', 'custom_footer_note', 'visible_fields', 'skipped_slots', 'auto_fill_sheet', 'start_offset', 'variant', 'size', 'qr_count'];

    /** @return array<string,mixed> */
    public static function validate(Request $request): array
    {
        return $request->validate([
            ...StickerPreparation::selectionRules(copies: true),
            'template_id' => ['nullable', new ShortflakeId],
            'settings' => ['sometimes', 'array:'.implode(',', self::OPTIONS)],
            'settings.printer_type' => ['sometimes', Rule::in(['standard', 'thermal'])],
            'settings.sheet_template' => ['sometimes', Rule::in(PrintTemplateFields::SHEETS)],
            'settings.thermal_roll_size' => ['sometimes', Rule::in(PrintTemplateFields::ROLLS)],
            'settings.color_schema' => ['sometimes', Rule::in(['monochrome', 'type_colored'])],
            'settings.barcode_type' => ['sometimes', Rule::in(['qr', 'code128', 'both'])],
            'settings.show_ean' => ['sometimes', 'boolean'],
            'settings.show_image' => ['sometimes', 'boolean'],
            'settings.image_position' => ['sometimes', Rule::in(['left', 'right', 'top'])],
            'settings.image_print_target' => ['sometimes', Rule::in(['both', 'model', 'items'])],
            'settings.custom_footer_note' => ['sometimes', 'nullable', 'string', 'max:160'],
            'settings.visible_fields' => ['sometimes', 'array:title,code,quantity,location,date,parent'],
            'settings.visible_fields.*' => ['boolean'],
            'settings.skipped_slots' => ['sometimes', 'array', 'list', 'max:70'],
            'settings.skipped_slots.*' => ['integer', 'distinct', 'between:1,70'],
            'settings.start_offset' => ['sometimes', 'integer', 'between:0,69'],
            'settings.auto_fill_sheet' => ['sometimes', 'boolean'],
            'settings.variant' => ['sometimes', Rule::in(['basic', 'middle', 'full', 'qr_only', 'adaptive'])],
            'settings.size' => ['sometimes', Rule::in(['small', 'medium', 'large', 'adaptive'])],
            'settings.qr_count' => ['sometimes', Rule::in(['12', '24', '40', '70'])],
            ...StickerPaletteSettings::rules('settings.accent_colors', required: false),
        ]);
    }
}
