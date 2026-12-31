import type { BarcodeType, PrintableEntity, StickerVariant } from './types';

export function resolveBarcodeType(
    item: PrintableEntity,
    variant: StickerVariant,
    barcodeType: BarcodeType,
): BarcodeType {
    if ((item.variantOverride ?? variant) === 'qr_only') {
        return 'qr';
    }
    return item.barcodeTypeOverride ?? barcodeType;
}

/**
 * Code 128-only stickers render locally; all other modes need a QR image.
 */
export function itemNeedsQrCode(
    item: PrintableEntity,
    variant: StickerVariant,
    barcodeType: BarcodeType,
): boolean {
    return resolveBarcodeType(item, variant, barcodeType) !== 'code128';
}
