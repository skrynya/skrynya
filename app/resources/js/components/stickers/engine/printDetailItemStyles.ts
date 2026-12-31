import stylesheet from './styles/detail-items.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayout';

/** Item rows, thumbnails, identifiers and quantities. */
export function buildDetailItemStyles(ctx: PrintContext): string {
    return renderPrintCss(stylesheet, {
        'thumbnail-size': ctx.isLarge ? '6.5mm' : '3.5mm',
        'thumbnail-radius': ctx.isLarge ? '1mm' : '0.6mm',
        'item-margin-right': ctx.isLarge ? '2mm' : '1.5px',
        'marker-size': ctx.isLarge ? '5px' : '3.5px',
        'item-gap': ctx.isLarge ? '1.8mm' : '3px',
        'item-padding': ctx.isLarge ? '0.8mm 0' : '0.5px 0',
        'item-indent': ctx.isLarge ? '2mm' : '5px',
    });
}
