import type { PrintableEntity } from './types';
import {
    placeStickers,
    type SheetPositions,
    type StickerPageSlot,
} from './printSheetSlots';

export type { StickerPageSlot } from './printSheetSlots';
export type { A4StickerFootprint } from './printMixedSheetPagination';
export { partitionMixedA4Sheets } from './printMixedSheetPagination';

/** Divide pre-cut labels or a uniform QR grid into pages of fixed slots. */
export function partitionFixedSheets(
    items: readonly PrintableEntity[],
    capacity: number,
    positions: SheetPositions,
    copiesByItem?: readonly number[],
): StickerPageSlot[][] {
    const slots = placeStickers(items, positions, copiesByItem);
    const pages: StickerPageSlot[][] = [];
    for (let i = 0; i < slots.length; i += capacity) {
        pages.push(slots.slice(i, i + capacity));
    }

    return pages.length > 0 ? pages : [[]];
}
