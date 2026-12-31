import type { PrintContext } from './printLayoutTypes';
import type { PrintableEntity } from './types';
import { getModelTheme } from './stickerModelTheme';
import { getStickerHeaderBadgeText } from './stickerEntityLabels';
import { createItemPrintContext } from './printEntityLayout';
import { SHEET_TEMPLATES } from './sheetTemplates';
import { getDetailedContents, getStickerHeadlines } from './stickerData';
import { renderDetailedList } from './stickerContentsHtml';
import {
    renderStickerImages,
    renderStickerCodes,
} from './standardStickerMediaHtml';
import {
    renderStats,
    renderLocation,
    renderStickerHeader,
    renderStickerHeadlines,
    renderStickerFooter,
    renderStickerFooterNote,
} from './standardStickerPartsHtml';
import {
    renderBlankSticker,
    resolveStickerBoxStyle,
    canUseCompactThermal,
} from './standardStickerGeometryHtml';
import { renderStandardStickerLayout } from './standardStickerLayoutHtml';

/**
 * Render a standard sticker (basic, middle and full variants).
 */
export function renderStandardSticker(
    item: PrintableEntity,
    ctx: PrintContext,
    itemIndex?: number,
): string {
    const itemCtx = createItemPrintContext(item, ctx);
    const isTemplate = Boolean(
        itemCtx.sheetTemplate && itemCtx.sheetTemplate !== 'standard_cut',
    );
    const tpl = isTemplate ? SHEET_TEMPLATES[itemCtx.sheetTemplate!] : null;

    if (item.entity?.isBlankSlot) return renderBlankSticker(itemCtx, tpl);

    const { isColored, printDate, showEan, isLarge } = itemCtx;
    const headlines = getStickerHeadlines(item, showEan);
    const theme = getModelTheme(item.type, isColored, itemCtx.accentColors);
    const localizedType = getStickerHeaderBadgeText(item).toUpperCase();
    const statsResult = renderStats(item, itemCtx);
    const statsClass =
        statsResult.count === 1 ? 'stats-grid is-single-stat' : 'stats-grid';
    const detailed = itemCtx.isBasic ? null : getDetailedContents(item);
    const detailedListHtml = renderDetailedList(item, itemCtx, detailed);
    const locationHtml = renderLocation(item, isLarge, itemCtx);
    const indexAttr =
        itemIndex !== undefined ? ` data-item-index="${itemIndex}"` : '';

    const visibleFields = itemCtx.visibleFields ?? {
        title: true,
        code: true,
        quantity: true,
        location: true,
        date: true,
        parent: true,
    };
    const showPrimary =
        visibleFields.code !== false && Boolean(headlines.primary);
    const showSecondary =
        visibleFields.title !== false && Boolean(headlines.secondary);
    const showLocation =
        visibleFields.location !== false && Boolean(locationHtml);
    const showQuantity =
        visibleFields.quantity !== false && Boolean(statsResult.html);
    const showDate = visibleFields.date !== false;

    const {
        imageTarget,
        hasImage,
        imageLeftHtml,
        imageTopHtml,
        imageRightHtml,
    } = renderStickerImages(item, itemCtx);
    const { barcodeType, barcode1DSvg, qrColumnHtml } = renderStickerCodes(
        item,
        itemCtx,
        theme,
    );
    const compactThermal = canUseCompactThermal(
        item,
        ctx,
        itemCtx,
        barcodeType,
        detailed,
        hasImage,
        imageTarget,
    );
    const shownLocationHtml = showLocation ? locationHtml : '';
    const shownStatsHtml = showQuantity
        ? `<div class="${statsClass}">${statsResult.html}</div>`
        : '';
    return renderStandardStickerLayout({
        itemCtx,
        compactThermal,
        indexAttr,
        stickerStyle: resolveStickerBoxStyle(itemCtx, tpl, theme),
        qrColumnHtml,
        headerHtml: renderStickerHeader(localizedType, theme, itemCtx),
        headlinesHtml: renderStickerHeadlines(
            headlines,
            theme,
            showPrimary,
            showSecondary,
        ),
        detailedListHtml,
        showLocation,
        showQuantity,
        shownLocationHtml,
        shownStatsHtml,
        footerHtml: renderStickerFooter(printDate, showDate),
        customFooterNoteHtml: renderStickerFooterNote(
            itemCtx.customFooterNote,
            compactThermal,
        ),
        imageLeftHtml,
        imageTopHtml,
        imageRightHtml,
        barcodeType,
        barcode1DSvg,
    });
}
