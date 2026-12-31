/** Stable public surface for the printing engine. */
export { resolveBarcodeType, itemNeedsQrCode } from './printBarcodeMode';
export type {
    PrintOptions,
    StickerLayout,
    PrintContext,
} from './printLayoutTypes';
export { THERMAL_DIMENSIONS_CONFIG } from './printStickerDimensions';
export {
    QR_PAGE_CAPACITY,
    resolveQrCopiesPerEntity,
    resolveStickerRowCopies,
    resolveQrJobDefaultCopies,
    calculateQrDistribution,
    calculateQrPageStats,
    type QrPrintDistribution,
} from './printQrCopies';
export {
    resolveStickerLayout,
    createPrintContext,
} from './printStickerGeometry';
export {
    resolveEntityLayout,
    createItemPrintContext,
} from './printEntityLayout';
export {
    createStickerPagePlan,
    partitionItemsIntoPages,
    type StickerPageMedia,
    type StickerPagePlan,
    type SheetPageStats,
} from './printPagePlan';
export { getSheetCapacity, calculateSheetPageStats } from './printPageStats';
export {
    resolveStickerPrintQuantity,
    computeAutoFilledItems,
} from './printRecipe';
