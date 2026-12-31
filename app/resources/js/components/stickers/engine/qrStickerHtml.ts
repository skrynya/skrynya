import { __ } from '@/composables/useTranslation';
import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { PrintableEntity } from './types';
import { getStickerHeadlines } from './stickerData';
import { getModelTheme } from './stickerModelTheme';
import { getStickerHeaderBadgeText } from './stickerEntityLabels';
import { createItemPrintContext } from './printEntityLayout';
import { byQrCount } from './printTypographyStyles';
import {
    getPrintLogoSvg,
    renderTypeBadgeSvg,
    renderQrImage,
} from './stickerSvgHtml';

/**
 * Render a compact QR-only sticker.
 */
export function renderQrOnlySticker(
    item: PrintableEntity,
    ctx: PrintContext,
    itemIndex?: number,
): string {
    const itemCtx = createItemPrintContext(item, ctx);
    const { isColored, showEan, qrMap } = itemCtx;
    const qrCount = itemCtx.qrCount ?? '24';
    const {
        stickerWidth: widthMm,
        stickerHeight: heightMm,
        qrBoxSize,
    } = itemCtx;

    const headlines = getStickerHeadlines(item, showEan);
    const theme = getModelTheme(item.type, isColored, itemCtx.accentColors);
    const localizedType = getStickerHeaderBadgeText(item).toUpperCase();
    const qrImageHtml = renderQrImage(qrMap[item.url]);

    const showHeader = qrCount !== '70';
    const showSecondary =
        ['12', '24', 'thermal'].includes(qrCount) &&
        Boolean(headlines.secondary);
    const showEanCode = showEan && Boolean(item.entity?.ean);
    const isDenseQrOnly = qrCount === '70';
    const indexAttr =
        itemIndex !== undefined ? ` data-item-index="${itemIndex}"` : '';

    const stickerWidthStyle = `width: ${widthMm} !important; max-width: ${widthMm} !important;`;
    const stickerHeightStyle = `height: ${heightMm} !important; max-height: ${heightMm} !important; min-height: ${heightMm} !important;`;
    const padding = isDenseQrOnly
        ? '1mm'
        : qrCount === '40'
          ? '1.5mm'
          : qrCount === '12'
            ? '2.5mm'
            : '2mm';
    const borderRadius = isDenseQrOnly
        ? '1.5mm'
        : qrCount === '12'
          ? '2.5mm'
          : '2mm';

    const qrCodeSize = byQrCount(qrCount, {
        '70': '6.5px',
        '40': '7.5px',
        '12': '11px',
        other: '9px',
    });
    const qrTitleSize = byQrCount(qrCount, {
        '70': '5px',
        '40': '6px',
        '12': '8px',
        other: '7px',
    });
    const qrBrandSize = byQrCount(qrCount, {
        '70': '4.5px',
        '40': '5.5px',
        '12': '7.5px',
        other: '6.5px',
    });
    const qrTypeSize = byQrCount(qrCount, {
        '70': '4.5px',
        '40': '5.5px',
        '12': '7px',
        other: '6px',
    });
    const qrSubcodeSize = byQrCount(qrCount, {
        '70': '5px',
        '40': '5.5px',
        '12': '7.5px',
        other: '6.5px',
    });

    return `
        <div class="sticker is-qr-only sticker-qr-${qrCount}"${indexAttr} style="${stickerWidthStyle} ${stickerHeightStyle} padding: ${padding} !important; border-radius: ${borderRadius} !important; --code-size: ${qrCodeSize}; --title-size: ${qrTitleSize}; --brand-size: ${qrBrandSize}; --type-size: ${qrTypeSize}; --subcode-size: ${qrSubcodeSize}; --sticker-border-color: ${theme.borderColor}; border: ${isDenseQrOnly ? '1px' : '1.5px'} solid ${theme.borderColor} !important; background: ${theme.bgColor}; flex-shrink: 0; box-sizing: border-box !important; overflow: hidden !important; display: flex; flex-direction: column; justify-content: space-between;">
            ${
                showHeader
                    ? `
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid ${theme.headerBorder} !important; padding-bottom: 1.5px; width: 100%; flex-shrink: 0; box-sizing: border-box;">
                    <div style="display: flex; align-items: center; gap: 2.5px;">
                        ${getPrintLogoSvg(theme.primaryColor, 8, 12)}
                        <span style="font-size: var(--brand-size); font-weight: 900; letter-spacing: 0.4px; color: ${theme.headerText} !important;">${escapeHtml(__('stickers.app_brand'))}</span>
                    </div>
                    ${renderTypeBadgeSvg(localizedType, theme, 'qr_only', itemCtx)}
                </div>
            `
                    : ''
            }

            <div style="display: flex; align-items: center; justify-content: center; flex: 1; width: 100%; min-height: 0; padding: 0.5mm 0;">
                <div style="width: ${qrBoxSize}; height: ${qrBoxSize}; max-width: ${qrBoxSize}; max-height: ${qrBoxSize}; display: flex; align-items: center; justify-content: center; background: #ffffff; border: 1.5px solid ${theme.borderColor} !important; border-radius: 2mm; padding: 0.5mm; box-sizing: border-box; flex-shrink: 0;">
                    ${qrImageHtml}
                </div>
            </div>

            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; min-width: 0; line-height: 1.15; flex-shrink: 0;">
                <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 900; font-size: var(--code-size); text-align: center; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: ${theme.headerText} !important;">
                    ${escapeHtml(headlines.primary)}
                </div>
                ${
                    showSecondary
                        ? `
                    <div style="font-size: var(--title-size); font-weight: 600; color: #4b5563; text-align: center; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        ${escapeHtml(headlines.secondary)}
                    </div>
                `
                        : ''
                }
                ${
                    showEanCode
                        ? `
                    <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: var(--subcode-size); color: #6b7280; text-align: center; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        ${escapeHtml(item.entity?.ean)}
                    </div>
                `
                        : ''
                }
            </div>
        </div>
    `;
}
