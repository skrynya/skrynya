import type { PrintableEntity } from './types';
import {
    placeStickers,
    type SheetPositions,
    type StickerPageSlot,
} from './printSheetSlots';

export interface A4StickerFootprint {
    widthFraction: number;
    heightMm: number;
}

interface StickerRow {
    slots: StickerPageSlot[];
    heightMm: number;
}

// A4 printable height with page margins and a buffer; width allows the existing 5% tolerance.
const MAX_A4_PAGE_HEIGHT_MM = 265;
const MAX_A4_ROW_WIDTH_FRACTION = 1.05;

/** Group measured stickers in order without splitting rows across pages. */
function* packRows(
    slots: readonly StickerPageSlot[],
    measureSticker: (item: PrintableEntity) => A4StickerFootprint,
): Generator<StickerRow> {
    let row: StickerRow = { slots: [], heightMm: 0 };
    let rowWidthFraction = 0;

    for (const slot of slots) {
        const { widthFraction, heightMm } = measureSticker(slot.item);
        if (
            row.slots.length > 0 &&
            rowWidthFraction + widthFraction > MAX_A4_ROW_WIDTH_FRACTION
        ) {
            yield row;
            row = { slots: [], heightMm: 0 };
            rowWidthFraction = 0;
        }

        row.slots.push(slot);
        rowWidthFraction += widthFraction;
        row.heightMm = Math.max(row.heightMm, heightMm);
    }

    if (row.slots.length > 0) yield row;
}

/** Pack whole rows of measured stickers into mixed-size A4 pages. */
export function partitionMixedA4Sheets(
    items: readonly PrintableEntity[],
    positions: SheetPositions,
    measureSticker: (item: PrintableEntity) => A4StickerFootprint,
): StickerPageSlot[][] {
    const slots = placeStickers(items, positions);
    const pages: StickerPageSlot[][] = [];
    let currentPage: StickerPageSlot[] = [];
    let currentHeightMm = 0;

    for (const row of packRows(slots, measureSticker)) {
        if (
            currentPage.length > 0 &&
            currentHeightMm + row.heightMm > MAX_A4_PAGE_HEIGHT_MM
        ) {
            pages.push(currentPage);
            currentPage = [];
            currentHeightMm = 0;
        }

        currentPage.push(...row.slots);
        currentHeightMm += row.heightMm;
    }

    if (currentPage.length > 0) pages.push(currentPage);
    return pages.length > 0 ? pages : [[]];
}
