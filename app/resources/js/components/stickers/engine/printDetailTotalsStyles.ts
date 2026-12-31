import stylesheet from './styles/detail-totals.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayout';

/** Overflow indicators, totals and footer. */
export function buildDetailTotalsStyles(ctx: PrintContext): string {
    return renderPrintCss(stylesheet, {
        'totals-margin': ctx.isLarge ? '2.5mm' : '1.5px',
        'totals-padding': ctx.isLarge ? '1.8mm' : '1px',
        'totals-font-size': ctx.isLarge
            ? 'var(--badge-size)'
            : 'var(--row-size)',
        'totals-indent': ctx.isLarge ? '3mm' : '8px',
    });
}
