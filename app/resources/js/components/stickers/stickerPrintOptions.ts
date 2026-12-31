import type { PrintOptions } from './engine/printLayoutTypes';
import type { PrintTemplate, QrMap } from './engine/types';
import { resolveStickerPalette, type StickerPalette } from './stickerPalette';
import type { PrintSettings } from './stickerSettings';

export function buildStickerPrintOptions(
    s: PrintSettings,
    recipe: PrintTemplate | null,
    palette: StickerPalette | undefined,
    qrMap: QrMap,
    printDate: string,
): PrintOptions {
    const thermal = s.printer_type === 'thermal';
    const parts = recipe?.items_config;
    const pureQr =
        !!parts?.length &&
        parts.every(
            (p) => p.variant === 'qr_only' && p.qr_count === parts[0].qr_count,
        );
    const variant = parts?.length ? (pureQr ? 'qr_only' : 'basic') : s.variant;
    return {
        variant,
        size: thermal ? 'thermal' : s.size,
        qrCount: thermal
            ? 'thermal'
            : pureQr
              ? (parts?.[0].qr_count ?? s.qr_count)
              : s.qr_count,
        qrQuantityMode: 'custom',
        qrCustomCount: 1,
        colorSchema: s.color_schema,
        accentColors: resolveStickerPalette(palette, s.accent_colors),
        showEan: s.show_ean,
        showImage: s.show_image,
        imagePosition: s.image_position,
        imagePrintTarget: s.image_print_target,
        qrMap,
        printDate,
        barcodeType: s.barcode_type,
        thermalRollSize: s.thermal_roll_size,
        sheetTemplate: s.sheet_template,
        startOffset: thermal
            ? 0
            : Math.max(0, Math.min(69, Math.trunc(s.start_offset || 0))),
        skippedSlots: thermal
            ? []
            : [
                  ...new Set(
                      s.skipped_slots
                          .split(/[,\s]+/)
                          .map(Number)
                          .filter(
                              (value) =>
                                  Number.isInteger(value) &&
                                  value >= 1 &&
                                  value <= 70,
                          )
                          .map((value) => value - 1),
                  ),
              ],
        visibleFields: s.visible_fields,
        customFooterNote: s.custom_footer_note,
        autoFillSheet: s.auto_fill_sheet,
    };
}
