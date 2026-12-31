import stylesheet from './styles/sticker-code.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayoutTypes';

/** QR box, scan badge and type icon. */
export function buildStickerCodeStyles(ctx: PrintContext): string {
    return renderPrintCss(stylesheet, {
        'top-qr-width': ctx.topQrWidth,
        'qr-box-size': ctx.qrBoxSize,
    });
}
