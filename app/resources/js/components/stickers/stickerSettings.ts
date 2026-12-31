import type {
    BarcodeType,
    ColorSchema,
    PrintTemplate,
    PrintTemplateItemConfig,
    PrinterType,
    SheetTemplateId,
    ThermalRollSize,
    StickerSize,
    StickerVariant,
    QrOnlyCount,
    VisibleFields,
} from './engine/types';
import { paletteValue, type StickerPaletteOverrides } from './stickerPalette';
import { SHEET_TEMPLATE_LIST } from './engine/sheetTemplates';

export type PrintSettings = {
    printer_type: PrinterType;
    sheet_template: SheetTemplateId;
    thermal_roll_size: ThermalRollSize;
    color_schema: ColorSchema;
    accent_colors: StickerPaletteOverrides;
    barcode_type: BarcodeType;
    show_ean: boolean;
    show_image: boolean;
    include_logo: boolean;
    image_position: 'left' | 'right' | 'top';
    image_print_target: 'both' | 'model' | 'items';
    custom_footer_note: string;
    visible_fields: VisibleFields;
    skipped_slots: string;
    auto_fill_sheet: boolean;
    start_offset: number;
    variant: StickerVariant;
    size: StickerSize;
    qr_count: QrOnlyCount;
    dpi: 203 | 300;
};
export const variants = [
    'basic',
    'middle',
    'full',
    'qr_only',
    'adaptive',
] as const;
export const sizes = ['small', 'medium', 'large', 'adaptive'] as const;
export const qrCounts = ['12', '24', '40', '70'] as const;
export const rolls = ['58x40', '58x30', '100x50', '100x150', '105'] as const;
export const sheets = SHEET_TEMPLATE_LIST;
export function defaultSettings(): PrintSettings {
    return {
        printer_type: 'standard',
        sheet_template: 'standard_cut',
        thermal_roll_size: '58x40',
        color_schema: 'type_colored',
        accent_colors: paletteValue(),
        barcode_type: 'qr',
        show_ean: true,
        show_image: true,
        include_logo: true,
        image_position: 'left',
        image_print_target: 'both',
        custom_footer_note: '',
        visible_fields: {
            title: true,
            code: true,
            quantity: true,
            location: true,
            date: true,
            parent: true,
        },
        skipped_slots: '',
        auto_fill_sheet: false,
        start_offset: 0,
        variant: 'basic',
        size: 'medium',
        qr_count: '24',
        dpi: 203,
    };
}
function pick<T extends string>(
    values: readonly T[],
    val: unknown,
    fallback: T,
): T {
    return values.includes(val as T) ? (val as T) : fallback;
}
export function templateSettings(template: PrintTemplate): PrintSettings {
    const defaults = defaultSettings();
    const opts = template.options ?? {};
    return {
        ...defaults,
        printer_type: pick(
            ['standard', 'thermal'],
            template.printer_type,
            defaults.printer_type,
        ),
        sheet_template: pick(
            sheets.map((sheet) => sheet.id),
            template.sheet_template,
            defaults.sheet_template,
        ),
        thermal_roll_size: pick(
            rolls,
            template.thermal_roll_size,
            defaults.thermal_roll_size,
        ),
        color_schema: pick(
            ['monochrome', 'type_colored'],
            template.color_schema,
            defaults.color_schema,
        ),
        barcode_type: pick(
            ['qr', 'code128', 'both'],
            template.barcode_type,
            defaults.barcode_type,
        ),
        accent_colors: paletteValue(opts.accent_colors),
        show_ean: opts.show_ean ?? defaults.show_ean,
        show_image: opts.show_image ?? defaults.show_image,
        image_position: pick(
            ['left', 'right', 'top'],
            opts.image_position,
            defaults.image_position,
        ),
        image_print_target: pick(
            ['both', 'model', 'items'],
            opts.image_print_target,
            defaults.image_print_target,
        ),
        custom_footer_note: String(opts.custom_footer_note ?? '').slice(0, 160),
        auto_fill_sheet: !!opts.auto_fill_sheet,
        visible_fields: { ...defaults.visible_fields, ...opts.visible_fields },
    };
}
export function normalizeParts(
    template: PrintTemplate,
    settings: PrintSettings,
): PrintTemplateItemConfig[] {
    return (template.items_config ?? []).slice(0, 12).map((part, index) => {
        const variant = pick(variants, part.variant, 'basic');
        return {
            id: String(part.id ?? index),
            label: String(part.label ?? '').slice(0, 255),
            variant,
            size:
                settings.printer_type === 'thermal'
                    ? 'thermal'
                    : pick(sizes, part.size, 'medium'),
            qr_count:
                settings.printer_type === 'thermal'
                    ? 'thermal'
                    : pick(qrCounts, part.qr_count, '24'),
            copies: Math.max(
                1,
                Math.min(50, Math.trunc(Number(part.copies) || 1)),
            ),
            barcode_type: pick<BarcodeType>(
                ['qr', 'code128', 'both'],
                part.barcode_type,
                settings.barcode_type,
            ),
        };
    });
}
