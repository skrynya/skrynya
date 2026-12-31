import { createItemPrintContext } from './printEntityLayout';
import { createPrintContext } from './printStickerGeometry';
import { createStickerPagePlan, type StickerPageMedia } from './printPagePlan';
import type { PrintContext, PrintOptions } from './printLayoutTypes';
import type { StickerPageSlot } from './printSheetPagination';
import { buildPrintStyles, resolvePageMargin } from './printStyles';
import { getStickerHeadlines } from './stickerData';
import {
    escapeHtml,
    renderQrOnlySticker,
    renderStandardSticker,
} from './stickerHtml';
import type { PrintableEntity } from './types';

export interface PrintPayload {
    fullHtmlDoc: string;
    printStyles: string;
    bodyContentHtml: string;
    pageTitle: string;
    paper: { widthMm: number; heightMm: number; marginMm: number };
    pageContents: string[];
}

/** Render a physical page identically for preview and the printed document. */
export function renderStickerSheetPage(
    slots: readonly StickerPageSlot[],
    ctx: PrintContext,
    media: StickerPageMedia,
): string {
    const stickers = slots
        .map(({ item, sourceIndex }) => {
            if (sourceIndex === null) return renderStandardSticker(item, ctx);

            const itemCtx = createItemPrintContext(item, ctx);
            return itemCtx.variant === 'qr_only'
                ? renderQrOnlySticker(item, itemCtx, sourceIndex)
                : renderStandardSticker(item, ctx, sourceIndex);
        })
        .join('');

    if (media === 'thermal') {
        return `<div class="thermal-page"><div class="thermal-container">${stickers}</div></div>`;
    }
    if (media === 'qr-grid') {
        return `<div class="sheet-page">${stickers}</div>`;
    }
    return `<div class="sheet-page-standard"><div class="container">${stickers}</div></div>`;
}

function resolvePageTitle(items: PrintableEntity[], showEan: boolean): string {
    if (items.length === 1) {
        return getStickerHeadlines(items[0], showEan).primary || 'sticker';
    }

    return `batch-stickers-${items.length}`;
}

export function wrapInHtmlDocument(
    pageTitle: string,
    printStyles: string,
    bodyContentHtml: string,
): string {
    return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data: blob:; base-uri 'none'; form-action 'none'">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>${escapeHtml(pageTitle)}</title>
    <style>
        ${printStyles}
    </style>
</head>
<body>
    ${bodyContentHtml}
</body>
</html>`;
}

/**
 * Generate printable HTML (full document, stylesheet and body) for the given entities.
 */
export function generatePrintPayload(
    items: PrintableEntity[],
    options: PrintOptions,
): PrintPayload | null {
    if (items.length === 0) return null;

    const ctx = createPrintContext(options);
    const { pages, media } = createStickerPagePlan(items, ctx);
    const pageContents = pages.map((page) =>
        renderStickerSheetPage(page, ctx, media),
    );
    const bodyContentHtml = pageContents.join('');
    const printStyles = buildPrintStyles(ctx);
    const pageTitle = resolvePageTitle(items, ctx.showEan);

    return {
        fullHtmlDoc: wrapInHtmlDocument(
            pageTitle,
            printStyles,
            bodyContentHtml,
        ),
        printStyles,
        bodyContentHtml,
        pageTitle,
        pageContents,
        paper: {
            widthMm: ctx.isThermal ? parseFloat(ctx.stickerWidth) : 210,
            heightMm: ctx.isThermal ? parseFloat(ctx.stickerHeight) : 297,
            marginMm: parseFloat(resolvePageMargin(ctx)),
        },
    };
}
