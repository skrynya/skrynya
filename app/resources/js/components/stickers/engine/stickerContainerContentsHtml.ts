import { __ } from '@/composables/useTranslation';
import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { DetailedContents, ModelTheme } from './types';
import { calculateTotalQuantity } from './stickerData';
import { getPrintIcon } from './stickerSvgHtml';
import {
    renderDetailCountStyle,
    renderNestedItemRow,
    type DetailRowOptions,
} from './stickerDetailRows';

export function renderContainerContents(
    detailed: DetailedContents,
    ctx: PrintContext,
    dynamicContainersLimit: number,
    options: DetailRowOptions,
    containerTheme: ModelTheme,
): string {
    const { isFull, isLarge, nestedItemsLimit } = ctx;
    const { showItemImages } = options;
    return detailed.containers.length > 0
        ? `
            <div class="detailed-section">
                <div class="detailed-section-title">
                    <div style="display: flex; align-items: center; gap: 3px;">
                        ${getPrintIcon('box', isLarge, containerTheme.primaryColor)}
                        <span>${__('stickers.qr_contained_containers')}</span>
                    </div>
                    <span class="count-badge" style="${renderDetailCountStyle(containerTheme)}">${detailed.totalContainersCount}</span>
                </div>
                <div class="detailed-rows ">
                    ${detailed.containers
                        .slice(0, dynamicContainersLimit)
                        .map((c) => {
                            const hasCThumb = Boolean(
                                showItemImages && c.image,
                            );
                            const cIconHtml = hasCThumb
                                ? `<img src="${escapeHtml(c.image)}" class="detailed-item-thumb" alt="" />`
                                : getPrintIcon(
                                      'box',
                                      isLarge,
                                      containerTheme.primaryColor,
                                  );
                            return `
                        <div class="container-block">
                            <div class="detailed-row">
                                ${cIconHtml}
                                <span class="row-code">${escapeHtml(c.code)}</span>
                                <span class="row-name">${escapeHtml(c.name || c.type)}</span>
                                ${c.itemsCount !== undefined ? `<span class="row-meta">(${escapeHtml(__('stickers.items_count', { count: c.itemsCount }))})</span>` : ''}
                            </div>
                            ${
                                isFull && c.items && c.items.length > 0
                                    ? `
                                <div class="nested-items">
                                    ${c.items
                                        .slice(0, nestedItemsLimit)
                                        .map((ci) =>
                                            renderNestedItemRow(ci, options),
                                        )
                                        .join('')}
                                    ${
                                        c.items.length > nestedItemsLimit
                                            ? `
                                        <div class="detailed-more">+${c.items.length - nestedItemsLimit} ${__('stickers.qr_child_items').toLowerCase()}...</div>
                                    `
                                            : ''
                                    }
                                    ${
                                        c.items.length > 1
                                            ? `
                                        <div class="nested-total-row">
                                            <span class="nested-total-label">${escapeHtml(__('stickers.total'))}:</span>
                                            <span class="nested-total-qty">${escapeHtml(calculateTotalQuantity(c.items))}</span>
                                        </div>
                                    `
                                            : ''
                                    }
                                </div>
                            `
                                    : ''
                            }
                        </div>
                    `;
                        })
                        .join('')}
                    ${
                        detailed.containers.length > dynamicContainersLimit
                            ? `
                        <div class="detailed-more">
                            +${detailed.containers.length - dynamicContainersLimit} ${__('stickers.qr_contained_containers').toLowerCase()}...
                        </div>
                    `
                            : ''
                    }
                </div>
            </div>
        `
        : '';
}
