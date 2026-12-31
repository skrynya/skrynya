import stylesheet from './styles/precut-stickers.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayoutTypes';
import type { SheetTemplateDefinition } from './sheetTemplates';
import { resolveContainerLayout } from './printSheetStyles';

/** Fixed-size labels for pre-cut sheets. */
export function buildPrecutStickerStyles(
    ctx: PrintContext,
    tpl: SheetTemplateDefinition,
    stickerBorder: string,
): string {
    return renderPrintCss(stylesheet, {
        'container-layout': resolveContainerLayout(ctx),
        'sticker-width': `${tpl.widthMm}mm`,
        'sticker-height': `${tpl.heightMm}mm`,
        'sticker-padding':
            tpl.heightMm < 40
                ? '1.5mm 2.5mm'
                : tpl.heightMm < 50
                  ? '2mm 3.5mm'
                  : '3.5mm 4mm',
        'sticker-border': stickerBorder,
        'sticker-radius': tpl.heightMm < 40 ? '1.5mm' : '2.5mm',
        'sticker-gap': tpl.heightMm < 40 ? '0.5mm' : '1.5mm',
    });
}
