import type { PrintableEntity } from './types';
import type { PrintContext, PrintOptions } from './printLayoutTypes';
import {
    partitionFixedSheets,
    partitionMixedA4Sheets,
    type A4StickerFootprint,
    type StickerPageSlot,
} from './printSheetPagination';
import { SHEET_TEMPLATES } from './sheetTemplates';
import { createItemPrintContext } from './printEntityLayout';
import {
    QR_PAGE_CAPACITY,
    resolveQrJobDefaultCopies,
    resolveStickerRowCopies,
} from './printQrCopies';

export interface SheetPageStats {
    capacity: number;
    totalPages: number;
    totalStickers: number;
    isThermal: boolean;
}

function measureA4Sticker(ctx: PrintContext): A4StickerFootprint {
    if (ctx.isQrOnly) {
        switch (ctx.qrCount) {
            case '12':
                return { widthFraction: 1 / 3, heightMm: 58 };
            case '40':
                return { widthFraction: 1 / 5, heightMm: 30 };
            case '70':
                return { widthFraction: 1 / 7, heightMm: 24 };
            default:
                return { widthFraction: 1 / 4, heightMm: 40 };
        }
    }

    if (ctx.isSmall) {
        return {
            widthFraction: 1 / 3,
            heightMm: ctx.isBasic ? 41 : ctx.isFull ? 79 : 59,
        };
    }

    if (ctx.isLarge) {
        return {
            widthFraction: 1,
            heightMm: ctx.isBasic ? 58.5 : ctx.isFull ? 116.5 : 86.5,
        };
    }

    return {
        widthFraction: 1 / 2,
        heightMm: ctx.isBasic ? 51.5 : ctx.isFull ? 97.5 : 71.5,
    };
}

export type StickerPageMedia = 'thermal' | 'qr-grid' | 'a4';

export interface StickerPagePlan {
    media: StickerPageMedia;
    pages: StickerPageSlot[][];
    stats: SheetPageStats;
}

/** Use the same ordered slots for printing, preview and counts. */
export function createStickerPagePlan(
    items: PrintableEntity[],
    options: PrintOptions,
): StickerPagePlan {
    const isThermal =
        options.variant === 'qr_only'
            ? options.qrCount === 'thermal'
            : options.size === 'thermal';
    const template =
        !isThermal &&
        options.sheetTemplate &&
        options.sheetTemplate !== 'standard_cut'
            ? SHEET_TEMPLATES[options.sheetTemplate]
            : null;
    const isPreCut = Boolean(template && template.capacity > 0);
    const isQrOnly = options.variant === 'qr_only';
    const isPureQr =
        isQrOnly &&
        items.every(
            (item) =>
                !item.variantOverride || item.variantOverride === 'qr_only',
        );
    const media = isThermal
        ? 'thermal'
        : isPureQr && !isPreCut
          ? 'qr-grid'
          : 'a4';
    const fixedCapacity = isThermal
        ? 1
        : isPreCut
          ? template!.capacity
          : isQrOnly
            ? (QR_PAGE_CAPACITY[options.qrCount] ?? 24)
            : null;

    const positions = {
        startOffset: isThermal ? 0 : Math.max(0, options.startOffset ?? 0),
        skippedSlots: new Set(isThermal ? [] : (options.skippedSlots ?? [])),
    };
    const usesQrCopies = isPureQr || (isQrOnly && !isThermal && !isPreCut);
    const qrDefaultCopies = resolveQrJobDefaultCopies(items.length, options);
    const copiesByItem = usesQrCopies
        ? items.map((item) =>
              resolveStickerRowCopies(item.copies, qrDefaultCopies, 500),
          )
        : undefined;
    const pages =
        items.length === 0
            ? []
            : fixedCapacity !== null
              ? partitionFixedSheets(
                    items,
                    fixedCapacity,
                    positions,
                    copiesByItem,
                )
              : partitionMixedA4Sheets(items, positions, (item) =>
                    measureA4Sticker(createItemPrintContext(item, options)),
                );

    let totalStickers = 0;
    for (const page of pages) {
        for (const slot of page) {
            if (slot.sourceIndex !== null) totalStickers++;
        }
    }

    return {
        media,
        pages,
        stats: {
            capacity:
                fixedCapacity ??
                Math.max(
                    1,
                    Math.round(totalStickers / Math.max(1, pages.length)),
                ),
            totalPages: pages.length,
            totalStickers,
            isThermal,
        },
    };
}

/** Return stickers (including blank placement markers) grouped by physical page. */
export function partitionItemsIntoPages(
    items: PrintableEntity[],
    options: PrintOptions,
): PrintableEntity[][] {
    return createStickerPagePlan(items, options).pages.map((page) =>
        page.map(({ item }) => item),
    );
}
