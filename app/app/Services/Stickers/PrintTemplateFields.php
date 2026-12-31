<?php

namespace App\Services\Stickers;

use App\Settings\StickerPaletteSettings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PrintTemplateFields
{
    public const SHEETS = ['standard_cut', 'avery_3474', 'avery_l7163', 'avery_l7166', 'avery_l7169', 'herma_4200', 'herma_4676'];

    public const ROLLS = ['105', '58x40', '58x30', '100x50', '100x150'];

    public const OPTIONS = ['show_ean', 'show_image', 'image_position', 'image_print_target', 'visible_fields', 'custom_footer_note', 'auto_fill_sheet', 'accent_colors'];

    /**
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public static function validate(array $input): array
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'entity_types' => ['required', 'array', 'list', 'min:1', 'max:8'],
            'entity_types.*' => ['required', 'distinct', Rule::in(['all', ...array_keys(StickerTypes::MODELS)])],
            'is_default' => ['required', 'boolean'],
            'printer_type' => ['required', Rule::in(['standard', 'thermal'])],
            'sheet_template' => ['required', Rule::in(self::SHEETS)],
            'thermal_roll_size' => ['nullable', Rule::in(self::ROLLS)],
            'color_schema' => ['required', Rule::in(['monochrome', 'type_colored'])],
            'barcode_type' => ['required', Rule::in(['qr', 'code128', 'both'])],
            'options' => ['required', 'array:'.implode(',', self::OPTIONS)],
            'options.show_ean' => ['sometimes', 'boolean'],
            'options.show_image' => ['sometimes', 'boolean'],
            'options.image_position' => ['sometimes', Rule::in(['left', 'right', 'top'])],
            'options.image_print_target' => ['sometimes', Rule::in(['both', 'model', 'items'])],
            'options.visible_fields' => ['sometimes', 'array:title,code,quantity,location,date,parent'],
            'options.visible_fields.*' => ['boolean'],
            'options.custom_footer_note' => ['nullable', 'string', 'max:160'],
            'options.auto_fill_sheet' => ['sometimes', 'boolean'],
            ...StickerPaletteSettings::rules('options.accent_colors', required: false),
            'items_config' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'items_config.*' => ['required', 'array:id,label,variant,size,qr_count,copies,barcode_type'],
            'items_config.*.id' => ['required', 'string', 'max:100', 'distinct'],
            'items_config.*.label' => ['nullable', 'string', 'max:255'],
            'items_config.*.variant' => ['required', Rule::in(['basic', 'middle', 'full', 'qr_only', 'adaptive'])],
            'items_config.*.size' => ['required', Rule::in(['small', 'medium', 'large', 'adaptive', 'thermal'])],
            'items_config.*.qr_count' => ['nullable', Rule::in(['12', '24', '40', '70', 'thermal'])],
            'items_config.*.copies' => ['required', 'integer', 'between:1,50'],
            'items_config.*.barcode_type' => ['nullable', Rule::in(['qr', 'code128', 'both'])],
        ])->validate();
        if ($data['printer_type'] === 'thermal' && empty($data['thermal_roll_size'])) {
            throw ValidationException::withMessages(['thermal_roll_size' => __('stickers.roll_required')]);
        }
        if (in_array('all', $data['entity_types'], true)) {
            $data['entity_types'] = ['all'];
        }

        if (array_key_exists('accent_colors', $data['options'])) {
            $data['options']['accent_colors'] = StickerPaletteSettings::normalize($data['options']['accent_colors']);
        }

        return $data;
    }
}
