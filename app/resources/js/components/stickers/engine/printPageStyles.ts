import type { PrintContext } from './printLayoutTypes';
import { SHEET_TEMPLATES } from './sheetTemplates';
import { buildSheetStyles } from './printSheetStyles';
import { buildPrecutStickerStyles } from './printPrecutStickerStyles';
import { buildStandardStickerStyles } from './printStandardStickerStyles';

export { byQrCount } from './printTypographyStyles';
export { resolvePageMargin } from './printSheetStyles';

/** Page styles in their original cascade order. */
export function buildPageStyles(ctx: PrintContext): string {
    const tpl =
        ctx.sheetTemplate && ctx.sheetTemplate !== 'standard_cut'
            ? SHEET_TEMPLATES[ctx.sheetTemplate]
            : undefined;
    const stickerBorder =
        ctx.isQrOnly && ctx.qrCount === '70'
            ? '1px solid var(--sticker-border-color, #111827)'
            : '1.5px solid var(--sticker-border-color, #111827)';
    const stickerStyles = tpl
        ? buildPrecutStickerStyles(ctx, tpl, stickerBorder)
        : buildStandardStickerStyles(ctx, stickerBorder);
    return buildSheetStyles(ctx) + stickerStyles + '\n';
}
