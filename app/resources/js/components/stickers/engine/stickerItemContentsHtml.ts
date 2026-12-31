import { __ } from '@/composables/useTranslation';
import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { DetailedContents } from './types';
import { calculateTotalQuantity } from './stickerData';
import { getPrintIcon } from './stickerSvgHtml';
import {
    renderDetailCountStyle,
    renderDetailItemRow,
    type DetailRowOptions,
} from './stickerDetailRows';

export function renderItemContents(
    detailed: DetailedContents,
    ctx: PrintContext,
    dynamicItemsLimit: number,
    options: DetailRowOptions,
): string {
    const { isLarge } = ctx;
    const { itemTheme } = options;
    return detailed.items.length > 0
        ? `
            <div class="detailed-section">
                <div class="detailed-section-title">
                    <div style="display: flex; align-items: center; gap: 3px;">
                        ${getPrintIcon('package', isLarge, itemTheme.primaryColor)}
                        <span>${__('stickers.qr_contained_items')}</span>
                    </div>
                    <span class="count-badge" style="${renderDetailCountStyle(itemTheme)}">${detailed.totalItemsCount}</span>
                </div>
                <div class="detailed-rows ">
                    ${detailed.items
                        .slice(0, dynamicItemsLimit)
                        .map((i) => renderDetailItemRow(i, options))
                        .join('')}
                    ${
                        detailed.items.length > dynamicItemsLimit
                            ? `
                        <div class="detailed-more">
                            +${detailed.items.length - dynamicItemsLimit} ${__('stickers.qr_child_items').toLowerCase()}...
                        </div>
                    `
                            : ''
                    }
                    <div class="detailed-total-row">
                        <span class="total-label">${escapeHtml(__('stickers.total'))}:</span>
                        <span class="total-qty">${escapeHtml(calculateTotalQuantity(detailed.items))}</span>
                    </div>
                </div>
            </div>
        `
        : '';
}
