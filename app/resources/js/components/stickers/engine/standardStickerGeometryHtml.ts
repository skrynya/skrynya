import type { PrintContext } from './printLayoutTypes';
import type { SheetTemplateDefinition } from './sheetTemplates';
import type {
    ModelTheme,
    BarcodeType,
    DetailedContents,
    ImagePrintTarget,
    PrintableEntity,
} from './types';

export function renderBlankSticker(
    itemCtx: PrintContext,
    tpl: SheetTemplateDefinition | null,
): string {
    const heightStyle = tpl
        ? `height: ${tpl.heightMm}mm !important; max-height: ${tpl.heightMm}mm !important; min-height: ${tpl.heightMm}mm !important;`
        : `min-height: ${itemCtx.stickerHeight} !important;`;
    const widthStyle = tpl
        ? `width: ${tpl.widthMm}mm !important; max-width: ${tpl.widthMm}mm !important;`
        : `width: ${itemCtx.stickerWidth} !important; max-width: ${itemCtx.stickerWidth} !important; flex-shrink: 0;`;
    return `
            <div class="sticker is-blank-slot" style="${widthStyle} ${heightStyle} visibility: hidden; border: none; background: transparent;" aria-hidden="true"></div>
        `;
}

export function resolveStickerBoxStyle(
    itemCtx: PrintContext,
    tpl: SheetTemplateDefinition | null,
    theme: ModelTheme,
): string {
    const stickerWidthStyle = tpl
        ? `width: ${tpl.widthMm}mm !important; max-width: ${tpl.widthMm}mm !important;`
        : `width: ${itemCtx.stickerWidth} !important; max-width: ${itemCtx.stickerWidth} !important;`;
    const stickerHeightStyle = tpl
        ? `height: ${tpl.heightMm}mm !important; max-height: ${tpl.heightMm}mm !important; min-height: ${tpl.heightMm}mm !important; overflow: hidden !important;`
        : `min-height: ${itemCtx.stickerHeight} !important;`;

    return `${stickerWidthStyle} ${stickerHeightStyle} --sticker-border-color: ${theme.borderColor}; border: 1.5px solid ${theme.borderColor} !important; background: ${theme.bgColor}; flex-shrink: 0; box-sizing: border-box !important;`;
}

export function canUseCompactThermal(
    item: PrintableEntity,
    ctx: PrintContext,
    itemCtx: PrintContext,
    barcodeType: BarcodeType,
    detailed: DetailedContents | null,
    hasImage: boolean,
    imageTarget: ImagePrintTarget,
): boolean {
    const { showEan } = itemCtx;
    // Higher-density labels retain the existing, full-width flowing layout.
    // In particular, nothing is truncated to qualify for the compact arrangement.
    return (
        ctx.isThermal &&
        !ctx.isQrOnly &&
        ctx.thermalRollSize === '58x40' &&
        itemCtx.isThermal &&
        barcodeType === 'qr' &&
        !hasImage &&
        (itemCtx.isBasic ||
            (item.type === 'container' &&
                detailed !== null &&
                detailed.containers.length === 0 &&
                detailed.items.length <= 4 &&
                !detailed.items.some(
                    (i) =>
                        (showEan && i.ean) ||
                        (itemCtx.showImage &&
                            imageTarget !== 'model' &&
                            i.image),
                )))
    );
}
