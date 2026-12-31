import stylesheet from './styles/standard-stickers.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayoutTypes';
import { byQrCount, bySize } from './printTypographyStyles';
import { resolveContainerLayout } from './printSheetStyles';

function resolveStickerPadding(ctx: PrintContext): string {
    if (ctx.isQrOnly) {
        return byQrCount(ctx.qrCount, {
            '70': '1mm',
            '40': '1.5mm',
            '12': '2.5mm',
            other: '2mm',
        });
    }
    return bySize(ctx, {
        small: '2.5mm 3mm',
        large: '4mm 5mm',
        other: '3.5mm 4mm',
    });
}

/** Flexible standard-cut and thermal sticker layouts. */
export function buildStandardStickerStyles(
    ctx: PrintContext,
    stickerBorder: string,
): string {
    const isDenseQrOnly = ctx.isQrOnly && ctx.qrCount === '70';
    const stickerRadius = isDenseQrOnly
        ? '1.5mm'
        : bySize(ctx, { small: '2.5mm', large: '4.5mm', other: '3.5mm' });
    const stickerGap = ctx.isQrOnly ? '0.5mm' : ctx.isSmall ? '1.5mm' : '2.5mm';
    const thermalPageBreak = ctx.isThermal
        ? 'page-break-after: always; break-after: page;'
        : '';

    return renderPrintCss(stylesheet, {
        'container-layout': resolveContainerLayout(ctx),
        'sticker-width': ctx.stickerWidth,
        'sticker-height': ctx.stickerHeight,
        'sticker-padding': resolveStickerPadding(ctx),
        'sticker-border': stickerBorder,
        'sticker-radius': stickerRadius,
        'sticker-gap': stickerGap,
        'thermal-page-break': thermalPageBreak,
    });
}
