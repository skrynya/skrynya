import type { QrOnlyCount, QrQuantityMode } from './types';
import type { PrintOptions } from './printLayoutTypes';

export const QR_PAGE_CAPACITY: Record<QrOnlyCount, number> = {
    '12': 12,
    '24': 24,
    '40': 40,
    '70': 70,
    thermal: 1,
};

/**
 * Resolve number of QR stickers to print per entity based on mode.
 * - 'full': Whole page for each entity (e.g. 24 on 24-grid).
 * - 'half': 1/2 of the page for each entity (e.g. 12 on 24-grid).
 * - 'custom': User-specified count for each entity.
 */
export function resolveQrCopiesPerEntity(
    qrCount: QrOnlyCount,
    qrQuantityMode: QrQuantityMode = 'full',
    qrCustomCount: number = 24,
): number {
    const isThermal = qrCount === 'thermal';
    const capacity = QR_PAGE_CAPACITY[qrCount] ?? 24;

    if (isThermal) {
        return qrQuantityMode === 'custom'
            ? resolveStickerRowCopies(qrCustomCount, 1, 500)
            : 1;
    }

    if (qrQuantityMode === 'half') {
        return Math.max(1, Math.floor(capacity / 2));
    }

    if (qrQuantityMode === 'custom') {
        return resolveStickerRowCopies(qrCustomCount, 1, 500);
    }

    // 'full': whole page for 1 entity
    return capacity;
}

export function resolveStickerRowCopies(
    copies: number | undefined,
    defaultCopies = 1,
    maximum = 99,
): number {
    return typeof copies === 'number' && Number.isFinite(copies)
        ? Math.max(1, Math.min(maximum, Math.floor(copies)))
        : defaultCopies;
}

/** Preserve legacy full-sheet printing until the operator edits that row. */
export function resolveQrJobDefaultCopies(
    itemsCount: number,
    {
        qrCount,
        qrQuantityMode,
        qrCustomCount,
    }: Pick<PrintOptions, 'qrCount' | 'qrQuantityMode' | 'qrCustomCount'>,
): number {
    return resolveQrCopiesPerEntity(
        qrCount,
        qrQuantityMode ?? (itemsCount > 1 ? 'custom' : 'full'),
        qrCustomCount ?? (itemsCount > 1 ? 1 : 24),
    );
}

export interface QrPrintDistribution {
    copiesByItem: number[];
    totalStickers: number;
    totalPages: number;
}

/**
 * Calculate copies per item, total stickers and page count for QR-only printing.
 * When multiple items are selected, stickers are packed continuously across sheet pages
 * so that entities share the same page (e.g. two 1/2-page items share 1 page, custom copies share pages)
 * instead of forcing 1 page per entity when not filled.
 */
export function calculateQrDistribution(
    itemsCount: number,
    qrCount: QrOnlyCount,
    qrQuantityMode: QrQuantityMode = 'full',
    qrCustomCount: number = 24,
): QrPrintDistribution {
    const isThermal = qrCount === 'thermal';
    const capacity = QR_PAGE_CAPACITY[qrCount] ?? 24;
    const safeItemsCount = Math.max(1, itemsCount);

    const copiesPerEntity = resolveQrCopiesPerEntity(
        qrCount,
        qrQuantityMode,
        qrCustomCount,
    );
    const copiesByItem = Array.from(
        { length: safeItemsCount },
        () => copiesPerEntity,
    );
    const totalStickers = safeItemsCount * copiesPerEntity;

    const totalPages = isThermal
        ? totalStickers
        : Math.max(1, Math.ceil(totalStickers / capacity));

    return {
        copiesByItem,
        totalStickers,
        totalPages,
    };
}

/**
 * Backward-compatible helper for quantity and pagination statistics.
 */
export function calculateQrPageStats(
    itemsCount: number,
    qrCount: QrOnlyCount,
    qrQuantityMode: QrQuantityMode = 'full',
    qrCustomCount: number = 24,
): { copiesPerModel: number; pagesPerModel: number; totalPages: number } {
    const dist = calculateQrDistribution(
        itemsCount,
        qrCount,
        qrQuantityMode,
        qrCustomCount,
    );
    const copiesPerModel = dist.copiesByItem[0] ?? 1;
    const pagesPerModel = Math.max(
        1,
        Math.ceil(copiesPerModel / (QR_PAGE_CAPACITY[qrCount] ?? 24)),
    );

    return { copiesPerModel, pagesPerModel, totalPages: dist.totalPages };
}
