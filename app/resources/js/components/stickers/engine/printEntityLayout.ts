import type { PrintableEntity, StickerSize, StickerVariant } from './types';
import type {
    PrintOptions,
    StickerLayout,
    PrintContext,
} from './printLayoutTypes';
import { resolveStickerLayout } from './printStickerGeometry';
import { SHEET_TEMPLATES } from './sheetTemplates';

/**
 * Resolve layout for an individual entity, accounting for adaptive / combined mode.
 */
export function resolveEntityLayout(
    item: PrintableEntity,
    options: PrintOptions,
): StickerLayout {
    const isTemplate = Boolean(
        options.sheetTemplate && options.sheetTemplate !== 'standard_cut',
    );
    const template = isTemplate
        ? SHEET_TEMPLATES[options.sheetTemplate!]
        : null;

    if (template) {
        const templateSize: StickerSize =
            template.widthMm >= 150
                ? 'large'
                : template.widthMm <= 65
                  ? 'small'
                  : 'medium';
        const canFitDetailed = template.heightMm >= 70;
        let itemVariant: StickerVariant = options.variant;

        if (options.variant === 'adaptive') {
            itemVariant =
                canFitDetailed &&
                (item.type === 'container' || item.type === 'equipment')
                    ? 'middle'
                    : 'basic';
        } else if (
            !canFitDetailed &&
            (options.variant === 'middle' || options.variant === 'full')
        ) {
            itemVariant = 'basic';
        }

        return resolveStickerLayout({
            ...options,
            variant: itemVariant,
            size: templateSize,
        });
    }

    const isAdaptiveVariant = options.variant === 'adaptive';
    const isAdaptiveSize = options.size === 'adaptive';

    const hasVariantOverride = Boolean(item.variantOverride);
    const hasSizeOverride = Boolean(item.sizeOverride);

    let itemVariant: StickerVariant = item.variantOverride ?? options.variant;
    let itemSize: StickerSize = item.sizeOverride ?? options.size;

    if (
        (!hasVariantOverride && isAdaptiveVariant) ||
        (!hasSizeOverride && isAdaptiveSize)
    ) {
        if (item.type === 'container') {
            if (!hasVariantOverride)
                itemVariant = isAdaptiveVariant ? 'middle' : options.variant;
            if (!hasSizeOverride)
                itemSize = isAdaptiveSize ? 'large' : options.size;
        } else if (item.type === 'equipment' || item.type === 'shelf') {
            if (!hasVariantOverride)
                itemVariant = isAdaptiveVariant ? 'middle' : options.variant;
            if (!hasSizeOverride)
                itemSize = isAdaptiveSize ? 'medium' : options.size;
        } else if (item.type === 'item' || item.type === 'serial_number') {
            if (!hasVariantOverride)
                itemVariant = isAdaptiveVariant ? 'basic' : options.variant;
            if (!hasSizeOverride)
                itemSize = isAdaptiveSize ? 'medium' : options.size;
        } else {
            // room, location, floor
            if (!hasVariantOverride)
                itemVariant = isAdaptiveVariant ? 'basic' : options.variant;
            if (!hasSizeOverride)
                itemSize = isAdaptiveSize ? 'large' : options.size;
        }
    }

    // Safety fallback for any remaining adaptive tags
    if (itemVariant === 'adaptive') itemVariant = 'basic';
    if (itemSize === 'adaptive') itemSize = 'medium';

    return resolveStickerLayout({
        ...options,
        variant: itemVariant,
        size: itemSize,
    });
}

export function createItemPrintContext(
    item: PrintableEntity,
    options: PrintOptions,
): PrintContext {
    const isOverride = Boolean(
        item.variantOverride ||
        item.sizeOverride ||
        item.qrCountOverride ||
        item.barcodeTypeOverride,
    );

    const effectiveOptions: PrintOptions = isOverride
        ? {
              ...options,
              variant: item.variantOverride ?? options.variant,
              size: item.sizeOverride ?? options.size,
              qrCount: item.qrCountOverride ?? options.qrCount,
              barcodeType: item.barcodeTypeOverride ?? options.barcodeType,
          }
        : options;

    return {
        ...effectiveOptions,
        ...resolveEntityLayout(item, effectiveOptions),
    };
}
