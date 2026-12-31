import type { PrintContext } from './printLayoutTypes';
import { getModelTheme } from './stickerModelTheme';
import { SHEET_TEMPLATES } from './sheetTemplates';
import type { DetailedContents, PrintableEntity } from './types';
import { resolveDetailLimits } from './stickerDetailLimits';
import { renderContainerContents } from './stickerContainerContentsHtml';
import { renderItemContents } from './stickerItemContentsHtml';

/** Render the middle/full contents box after applying the label's display limits. */
export function renderDetailedList(
    item: PrintableEntity,
    ctx: PrintContext,
    detailed: DetailedContents | null,
): string {
    if (
        ctx.isBasic ||
        !detailed ||
        (!detailed.containers.length && !detailed.items.length)
    )
        return '';
    const tpl =
        ctx.sheetTemplate && ctx.sheetTemplate !== 'standard_cut'
            ? SHEET_TEMPLATES[ctx.sheetTemplate]
            : undefined;
    if (tpl && tpl.heightMm < 70) return '';
    const { isColored, accentColors, showEan, showImage, imagePrintTarget } =
        ctx;
    const options = {
        showEan,
        showItemImages: Boolean(
            showImage &&
            (imagePrintTarget === undefined ||
                imagePrintTarget === 'items' ||
                imagePrintTarget === 'both'),
        ),
        itemTheme: getModelTheme('item', isColored, accentColors),
        serialTheme: getModelTheme('serial_number', isColored, accentColors),
    };
    const limits = resolveDetailLimits(item, ctx, detailed);
    const containersHtml = renderContainerContents(
        detailed,
        ctx,
        limits.containers,
        options,
        getModelTheme('container', isColored, accentColors),
    );
    const itemsHtml = renderItemContents(detailed, ctx, limits.items, options);
    return `
            <div class="detailed-box ">
                ${containersHtml}
                ${itemsHtml}
            </div>
        `;
}
