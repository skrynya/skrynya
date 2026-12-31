import thermalLastStickerCss from './styles/thermal-last-sticker.css?raw';
import stylesheet from './styles/sticker-header.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayoutTypes';

export function buildStickerHeaderStyles(ctx: PrintContext): string {
    const thermalLastSticker = ctx.isThermal ? thermalLastStickerCss : '';

    const imageSideSize = ctx.isSmall
        ? '11mm'
        : ctx.isThermal
          ? '14mm'
          : ctx.isLarge
            ? '32mm'
            : '14mm';
    const imageTopMaxHeight = ctx.isSmall
        ? '10mm'
        : ctx.isThermal
          ? '13mm'
          : ctx.isLarge
            ? '32mm'
            : '13mm';

    return renderPrintCss(stylesheet, {
        'thermal-last-sticker': thermalLastSticker,
        'top-qr-width': ctx.topQrWidth,
        'image-side-size': imageSideSize,
        'image-top-max-height': imageTopMaxHeight,
    });
}
