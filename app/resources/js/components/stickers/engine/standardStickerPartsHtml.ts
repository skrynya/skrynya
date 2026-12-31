import { __ } from '@/composables/useTranslation';
import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { ModelTheme, PrintableEntity } from './types';
import {
    getStatsBadges,
    resolveLocation,
    type getStickerHeadlines,
} from './stickerData';
import { getModelTheme } from './stickerModelTheme';
import {
    getPrintIcon,
    getPrintLogoSvg,
    renderTypeBadgeSvg,
} from './stickerSvgHtml';

export function renderStickerHeader(
    localizedType: string,
    theme: ModelTheme,
    itemCtx: PrintContext,
): string {
    const { isLarge } = itemCtx;
    return `<div class="sticker-header" style="border-bottom: 1.5px solid ${theme.headerBorder} !important;">
                <div style="display: flex; align-items: center; gap: 4px;">
                    ${getPrintLogoSvg(theme.primaryColor, isLarge ? 13 : 10, isLarge ? 18 : 14)}
                    <span style="font-size: var(--brand-size); font-weight: 900; letter-spacing: 0.5px; color: ${theme.headerText} !important;">${escapeHtml(__('stickers.app_brand'))}</span>
                </div>
                ${renderTypeBadgeSvg(localizedType, theme, 'standard', itemCtx)}
            </div>`;
}

export function renderStickerHeadlines(
    headlines: ReturnType<typeof getStickerHeadlines>,
    theme: ModelTheme,
    showPrimary: boolean,
    showSecondary: boolean,
): string {
    return `<div>
                        ${
                            showPrimary
                                ? `
                            <div class="row-entity-code ${headlines.isRoom ? 'is-room' : ''}" style="color: ${theme.headerText} !important;">
                                ${escapeHtml(headlines.primary)}
                            </div>
                        `
                                : ''
                        }
                        ${
                            showSecondary
                                ? `
                            <div class="row-entity-title ${headlines.isRoom ? 'is-room' : ''}">
                                ${escapeHtml(headlines.secondary)}
                            </div>
                        `
                                : ''
                        }
                    </div>`;
}

export function renderStickerFooter(
    printDate: string,
    showDate: boolean,
): string {
    return `<div class="footer-row">
                <span>${__('stickers.qr_scan_instruction')}</span>
                ${showDate ? `<span style="font-family: monospace;">${escapeHtml(printDate)}</span>` : ''}
            </div>`;
}

export function renderStickerFooterNote(
    note: string | undefined,
    compactThermal: boolean,
): string {
    return note
        ? `
        <div${compactThermal ? ' class="compact-thermal-note"' : ''} style="font-size: 7.5px; font-weight: 700; color: #475569; text-align: center; border-top: 1px dashed #cbd5e1; padding-top: 1.5px; margin-top: 2.5px; letter-spacing: 0.2px;">
            ${escapeHtml(note)}
        </div>
    `
        : '';
}

/**
 * Render the key/value statistics grid shown next to the QR code.
 */
export function renderStats(
    item: PrintableEntity,
    ctx: PrintContext,
): { html: string; count: number } {
    const { showEan } = ctx;
    const stats = getStatsBadges(item, showEan);
    const html = stats
        .map(
            (s) => `
        <div class="stat-item">
            <span class="stat-label">${escapeHtml(s.label)}:</span>
            <span class="stat-value">${escapeHtml(s.value)}</span>
        </div>
    `,
        )
        .join('');
    return { html, count: stats.length };
}

/**
 * Render the location row (parent place of the entity).
 */
export function renderLocation(
    item: PrintableEntity,
    isLarge: boolean,
    ctx: PrintContext,
): string {
    const location = resolveLocation(item);
    const locationHtml = location
        ? `
        <div class="location-row">
            ${getPrintIcon('mapPin', isLarge, getModelTheme('location', ctx.isColored, ctx.accentColors).primaryColor)}
            <span>${escapeHtml(location)}</span>
        </div>
    `
        : '';
    return locationHtml;
}
