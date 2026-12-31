import type { PrintContext } from './printLayout';
import { buildDetailSummaryStyles } from './printDetailSummaryStyles';
import DETAIL_NESTED_STYLES from './styles/detail-nested.css?raw';
import { buildDetailItemStyles } from './printDetailItemStyles';
import { buildDetailTotalsStyles } from './printDetailTotalsStyles';

/** Preserve the cascade order for preview, HTML and PDF printing. */
export function buildDetailStyles(ctx: PrintContext): string {
    return (
        buildDetailSummaryStyles(ctx) +
        DETAIL_NESTED_STYLES +
        buildDetailItemStyles(ctx) +
        buildDetailTotalsStyles(ctx)
    );
}
