import type { PrintableEntity } from './types';

export interface StickerPageSlot {
    item: PrintableEntity;
    sourceIndex: number | null;
}

export interface SheetPositions {
    startOffset: number;
    skippedSlots: ReadonlySet<number>;
}

function blankSlot(slotIndex: number): PrintableEntity {
    return {
        id: `__blank__${slotIndex}`,
        type: 'item',
        title: '',
        code: '',
        url: '',
        entity: { isBlankSlot: true, slotIndex },
    };
}

export function placeStickers(
    items: readonly PrintableEntity[],
    { startOffset, skippedSlots }: SheetPositions,
    copiesByItem?: readonly number[],
): StickerPageSlot[] {
    const slots: StickerPageSlot[] = [];
    for (let i = 0; i < startOffset; i++) {
        slots.push({ item: blankSlot(i), sourceIndex: null });
    }

    let slotIndex = startOffset;
    const appendSticker = (
        item: PrintableEntity,
        sourceIndex: number,
    ): void => {
        while (skippedSlots.has(slotIndex)) {
            slots.push({ item: blankSlot(slotIndex), sourceIndex: null });
            slotIndex++;
        }

        slots.push({ item, sourceIndex });
        slotIndex++;
    };

    if (copiesByItem === undefined) {
        for (const [index, item] of items.entries()) {
            appendSticker(item, index);
        }
    } else {
        items.forEach((item, index) => {
            const copies = copiesByItem[index] ?? 1;
            for (let c = 0; c < copies; c++) {
                appendSticker(item, index);
            }
        });
    }

    return slots;
}
