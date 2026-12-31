import type { PrintTemplate, PrintableEntity } from './types';
import type { PrintOptions } from './printLayoutTypes';
import { resolveStickerRowCopies } from './printQrCopies';
import { SHEET_TEMPLATES } from './sheetTemplates';

function stickerRecipe(
    template?: PrintTemplate | null,
): PrintTemplate['items_config'] | null {
    const parts = template?.items_config;
    return Array.isArray(parts) && parts.length > 0 ? parts : null;
}

/** Recipe parts already represent individual labels; only manual jobs apply a QR multiplier. */
export function resolveStickerPrintQuantity(
    quantity: Pick<PrintOptions, 'qrQuantityMode' | 'qrCustomCount'>,
    template?: PrintTemplate | null,
): Pick<PrintOptions, 'qrQuantityMode' | 'qrCustomCount'> {
    return stickerRecipe(template)
        ? { qrQuantityMode: 'custom', qrCustomCount: 1 }
        : quantity;
}

/**
 * Compute auto-filled items to fill the entire remaining slots of the sheet(s) without paper waste.
 */
export function computeAutoFilledItems(
    items: PrintableEntity[],
    options: Pick<
        PrintOptions,
        | 'variant'
        | 'size'
        | 'qrCount'
        | 'autoFillSheet'
        | 'sheetTemplate'
        | 'startOffset'
    >,
    template?: PrintTemplate | null,
): PrintableEntity[] {
    if (items.length === 0) return [];

    const baseList: PrintableEntity[] = [];

    // If template has multi-sticker items_config, expand each entity according to the template recipe
    const recipe = stickerRecipe(template);
    if (recipe) {
        items.forEach((item) => {
            const entityCopies = resolveStickerRowCopies(item.copies);
            for (let c = 0; c < entityCopies; c++) {
                recipe.forEach((part, partIdx) => {
                    const partCopies = Math.max(
                        1,
                        Math.min(50, part.copies ?? 1),
                    );
                    for (let p = 0; p < partCopies; p++) {
                        baseList.push({
                            ...item,
                            id: `${item.id}_tpl_${part.id || partIdx}_${c}_${p}`,
                            copies: 1,
                            sourceRecordKey: item.type + ':' + item.id,
                            variantOverride: part.variant,
                            sizeOverride: part.size,
                            qrCountOverride: part.qr_count ?? undefined,
                            barcodeTypeOverride: part.barcode_type,
                            labelOverride: part.label,
                        });
                    }
                });
            }
        });
    } else {
        // Standard expansion by per-item copies
        for (const item of items) {
            const count = resolveStickerRowCopies(item.copies);
            for (let i = 0; i < count; i++) {
                baseList.push(item);
            }
        }
    }

    const isThermal =
        options.variant === 'qr_only'
            ? options.qrCount === 'thermal'
            : options.size === 'thermal';
    if (isThermal || !options.autoFillSheet) {
        return baseList;
    }

    // Determine the sheet capacity for the active layout
    let capacity = 8;
    if (options.sheetTemplate && options.sheetTemplate !== 'standard_cut') {
        const tpl = SHEET_TEMPLATES[options.sheetTemplate];
        if (tpl && tpl.capacity > 0) {
            capacity = tpl.capacity;
        }
    } else {
        const safeSize = options.size === 'adaptive' ? 'medium' : options.size;
        if (safeSize === 'large') capacity = 4;
        else if (safeSize === 'small') capacity = 18;
        else capacity = 8;
    }

    const startOffset = Math.max(0, options.startOffset ?? 0);

    const currentTotal = baseList.length;
    const totalSlotsWithOffset = currentTotal + startOffset;
    const pagesCount = Math.max(1, Math.ceil(totalSlotsWithOffset / capacity));
    const targetTotalSlots = pagesCount * capacity - startOffset;
    const extraSlots = targetTotalSlots - currentTotal;

    if (extraSlots <= 0) {
        return baseList;
    }

    const result = [...baseList];
    const fillerSlots = recipe ? baseList : items;
    for (let i = 0; i < extraSlots; i++) {
        // Recipe parts are already expanded physical labels, not another copy of the record.
        result.push({ ...fillerSlots[i % fillerSlots.length], copies: 1 });
    }

    return result;
}
