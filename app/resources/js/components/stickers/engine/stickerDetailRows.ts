import { escapeHtml, formatQuantity } from './stickerHtmlText';
import type { DetailedContainedItem, ModelTheme } from './types';

export interface DetailRowOptions {
    showEan: boolean;
    showItemImages: boolean;
    itemTheme: ModelTheme;
    serialTheme: ModelTheme;
}

function renderItemFields(
    item: DetailedContainedItem,
    { showEan, showItemImages, itemTheme, serialTheme }: DetailRowOptions,
) {
    const bulletColor = (item.serial_number ? serialTheme : itemTheme)
        .bulletColor;
    const eanHtml =
        showEan && item.ean
            ? `<span class="row-ean">EAN: ${escapeHtml(item.ean)}</span>`
            : '';
    const serial =
        item.serial_number ||
        (item.code && !item.code.startsWith('#') && item.code !== item.ean
            ? item.code
            : '');
    const snHtml = serial
        ? `<span class="row-sn" title="S/N: ${escapeHtml(serial)}"><span class="sn-label">S/N:</span>${escapeHtml(serial)}</span>`
        : '';
    const thumbHtml =
        showItemImages && item.image
            ? `<img src="${escapeHtml(item.image)}" class="detailed-item-thumb" alt="" />`
            : `<span class="bullet-dot" style="background-color: ${bulletColor};"></span>`;
    return { eanHtml, snHtml, thumbHtml };
}

export function renderDetailCountStyle(theme: ModelTheme): string {
    return `background:${theme.primaryColor}15;color:${theme.headerText};`;
}

export function renderNestedItemRow(
    ci: DetailedContainedItem,
    options: DetailRowOptions,
): string {
    const {
        eanHtml: ciEanHtml,
        snHtml: ciSnHtml,
        thumbHtml: ciThumbHtml,
    } = renderItemFields(ci, options);
    return `
                                            <div class="nested-item-row">
                                                <span class="nested-arrow">↳</span>
                                                ${ciThumbHtml}
                                                <span class="nested-name">${escapeHtml(ci.name)}</span>
                                                ${ciEanHtml}
                                                ${ciSnHtml}
                                                <span class="row-qty">${formatQuantity(ci.quantity, ci.unit)}</span>
                                            </div>
                                        `;
}

export function renderDetailItemRow(
    i: DetailedContainedItem,
    options: DetailRowOptions,
): string {
    const { eanHtml, snHtml, thumbHtml } = renderItemFields(i, options);
    return `
                            <div class="detailed-row">
                                ${thumbHtml}
                                <span class="row-name">${escapeHtml(i.name)}</span>
                                ${eanHtml}
                                ${snHtml}
                                <span class="row-qty">${formatQuantity(i.quantity, i.unit)}</span>
                            </div>
                        `;
}
