import stylesheet from './styles/detail-summary.css?raw';
import { renderPrintCss } from './renderPrintCss';
import type { PrintContext } from './printLayout';

/** Stock summary, section headers, badges and detailed content grid. */
export function buildDetailSummaryStyles(ctx: PrintContext): string {
    return renderPrintCss(stylesheet, {
        'summary-gap': ctx.isLarge ? '8mm' : '4mm',
        'summary-grid-gap': ctx.isLarge ? '2.5mm 8mm' : '1.5mm 4mm',
    });
}
