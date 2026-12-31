import type {
    PrintableEntity,
    StickerVariant,
    StickerSize,
    QrOnlyCount,
    QrQuantityMode,
    SheetTemplateId,
} from './types';
import type { PrintOptions } from './printLayoutTypes';
import { createStickerPagePlan, type SheetPageStats } from './printPagePlan';
import { QR_PAGE_CAPACITY, calculateQrDistribution } from './printQrCopies';
import { SHEET_TEMPLATES } from './sheetTemplates';

/**
 * Capacity (number of stickers per A4 page or per label) for each size and variant.
 */
export function getSheetCapacity(
    variant: StickerVariant,
    size: StickerSize,
    qrCount: QrOnlyCount,
    templateId?: SheetTemplateId,
): number {
    if (templateId && templateId !== 'standard_cut') {
        const tpl = SHEET_TEMPLATES[templateId];
        if (tpl && tpl.capacity > 0) return tpl.capacity;
    }
    if (variant === 'qr_only') {
        return QR_PAGE_CAPACITY[qrCount] ?? 24;
    }
    if (size === 'thermal') {
        return 1;
    }
    if (size === 'adaptive' || variant === 'adaptive') {
        return 4;
    }
    if (size === 'large') {
        if (variant === 'basic') return 4;
        if (variant === 'middle') return 3;
        return 2;
    }
    if (size === 'medium') {
        if (variant === 'basic') return 8;
        if (variant === 'middle') return 6;
        return 4;
    }
    if (variant === 'basic') return 18;
    if (variant === 'middle') return 12;
    return 9;
}

export function calculateSheetPageStats(
    itemsInput: number | PrintableEntity[],
    variant: StickerVariant,
    size: StickerSize,
    qrCount: QrOnlyCount,
    qrQuantityMode?: QrQuantityMode,
    qrCustomCount?: number,
    extraOptions?: Partial<PrintOptions>,
): SheetPageStats {
    if (Array.isArray(itemsInput)) {
        return createStickerPagePlan(itemsInput, {
            variant,
            size,
            qrCount,
            qrQuantityMode,
            qrCustomCount,
            colorSchema: 'type_colored',
            showEan: true,
            qrMap: {},
            printDate: '',
            ...extraOptions,
        }).stats;
    }

    const isThermal =
        variant === 'qr_only' ? qrCount === 'thermal' : size === 'thermal';
    if (variant === 'qr_only') {
        const dist = calculateQrDistribution(
            itemsInput,
            qrCount,
            qrQuantityMode,
            qrCustomCount,
        );
        return {
            capacity: QR_PAGE_CAPACITY[qrCount] ?? 24,
            totalPages: dist.totalPages,
            totalStickers: dist.totalStickers,
            isThermal,
        };
    }

    const capacity = getSheetCapacity(variant, size, qrCount);
    const safeCount = Math.max(1, itemsInput);
    const totalPages = isThermal
        ? safeCount
        : Math.max(1, Math.ceil(safeCount / capacity));

    return {
        capacity,
        totalPages,
        totalStickers: safeCount,
        isThermal,
    };
}
