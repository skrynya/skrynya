import type { StickerSize } from './types';
import { DEFAULT_VISIBLE_FIELDS } from './types';
import type {
    PrintOptions,
    StickerLayout,
    PrintContext,
} from './printLayoutTypes';
import {
    QR_ONLY_DIMENSIONS,
    STANDARD_DIMENSIONS,
    THERMAL_DIMENSIONS_CONFIG,
} from './printStickerDimensions';
import { resolveQrCopiesPerEntity } from './printQrCopies';
import { SHEET_TEMPLATES } from './sheetTemplates';

/**
 * Resolve sticker dimensions and flags from the selected print options.
 */
export function resolveStickerLayout(options: PrintOptions): StickerLayout {
    const {
        variant,
        size,
        qrCount,
        colorSchema,
        qrQuantityMode,
        qrCustomCount,
    } = options;

    const safeVariant = variant === 'adaptive' ? 'basic' : variant;
    const safeSize = size === 'adaptive' ? 'medium' : size;

    const isQrOnly = safeVariant === 'qr_only';
    const isThermal = isQrOnly ? qrCount === 'thermal' : safeSize === 'thermal';
    const isSmall = safeSize === 'small';
    const isLarge = safeSize === 'large';
    const isBasic = safeVariant === 'basic';
    const isFull = safeVariant === 'full';
    const isColored = colorSchema === 'type_colored';

    let qrCopiesPerModel = 1;
    if (isQrOnly) {
        qrCopiesPerModel = resolveQrCopiesPerEntity(
            qrCount,
            qrQuantityMode,
            qrCustomCount,
        );
    }

    const barcodeType = options.barcodeType ?? 'qr';
    const visibleFields = options.visibleFields ?? {
        ...DEFAULT_VISIBLE_FIELDS,
    };
    const customFooterNote = options.customFooterNote;
    const thermalRollSize = options.thermalRollSize ?? '105';
    const sheetTemplate = isThermal ? undefined : options.sheetTemplate;

    const base = {
        isQrOnly,
        isThermal,
        isSmall,
        isLarge,
        isBasic,
        isFull,
        isColored,
        nestedItemsLimit: isSmall ? 2 : isLarge ? 4 : 3,
        qrCopiesPerModel,
        barcodeType,
        visibleFields,
        customFooterNote,
        sheetTemplate,
        thermalRollSize,
    };

    if (isQrOnly) {
        const dimensions =
            QR_ONLY_DIMENSIONS[qrCount] ?? QR_ONLY_DIMENSIONS['24'];
        const fixedSheet =
            sheetTemplate && sheetTemplate !== 'standard_cut'
                ? SHEET_TEMPLATES[sheetTemplate]
                : null;

        return {
            ...base,
            stickerWidth: fixedSheet
                ? fixedSheet.widthMm + 'mm'
                : dimensions.width,
            stickerHeight: fixedSheet
                ? fixedSheet.heightMm + 'mm'
                : dimensions.height,
            topQrWidth: STANDARD_DIMENSIONS.medium.topQrWidth,
            qrBoxSize: fixedSheet
                ? Math.min(fixedSheet.heightMm - 10, fixedSheet.widthMm - 10) +
                  'mm'
                : dimensions.qrBox,
        };
    }

    // Check if an Avery / pre-cut sheet template is selected
    if (sheetTemplate && sheetTemplate !== 'standard_cut') {
        const tpl = SHEET_TEMPLATES[sheetTemplate];
        if (tpl) {
            const templateSize: StickerSize =
                tpl.widthMm >= 150
                    ? 'large'
                    : tpl.widthMm <= 65
                      ? 'small'
                      : 'medium';
            const canFitDetailed = tpl.heightMm >= 70;
            const safeVariant =
                !canFitDetailed &&
                (options.variant === 'middle' || options.variant === 'full')
                    ? 'basic'
                    : options.variant;
            const isBasic = safeVariant === 'basic';
            const isFull = safeVariant === 'full';

            return {
                ...base,
                isSmall: templateSize === 'small',
                isLarge: templateSize === 'large',
                isBasic,
                isFull,
                nestedItemsLimit:
                    templateSize === 'small'
                        ? 2
                        : templateSize === 'large'
                          ? 4
                          : 3,
                stickerWidth: `${tpl.widthMm}mm`,
                stickerHeight: `${tpl.heightMm}mm`,
                topQrWidth:
                    templateSize === 'small'
                        ? '20mm'
                        : STANDARD_DIMENSIONS.medium.topQrWidth,
                qrBoxSize:
                    templateSize === 'small'
                        ? '16mm'
                        : tpl.heightMm < 45
                          ? '20mm'
                          : STANDARD_DIMENSIONS.medium.qrBox,
            };
        }
    }

    // Check if a specific thermal roll size is selected
    if (isThermal) {
        const thermalDims =
            THERMAL_DIMENSIONS_CONFIG[thermalRollSize] ??
            THERMAL_DIMENSIONS_CONFIG['105'];
        const heightKey = isBasic ? 'basic' : isFull ? 'full' : 'middle';
        return {
            ...base,
            stickerWidth: thermalDims.width,
            stickerHeight: thermalDims.heights[heightKey],
            topQrWidth: thermalDims.topQrWidth,
            qrBoxSize: thermalDims.qrBox,
        };
    }

    const dimensions =
        STANDARD_DIMENSIONS[safeSize] ?? STANDARD_DIMENSIONS.medium;
    const heightKey = isBasic ? 'basic' : isFull ? 'full' : 'middle';

    return {
        ...base,
        stickerWidth: dimensions.width,
        stickerHeight: dimensions.heights[heightKey],
        topQrWidth: dimensions.topQrWidth,
        qrBoxSize: dimensions.qrBox,
    };
}

/**
 * Build the full print context from the selected options.
 */
export function createPrintContext(options: PrintOptions): PrintContext {
    return { ...options, ...resolveStickerLayout(options) };
}
