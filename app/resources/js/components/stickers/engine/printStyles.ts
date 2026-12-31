import type { PrintContext } from './printLayoutTypes';
import { buildDetailStyles } from './printDetailStyles';
import { buildStickerHeaderStyles } from './printStickerHeaderStyles';
import STICKER_IDENTITY_STYLES from './styles/sticker-identity.css?raw';
import { buildStickerCodeStyles } from './printStickerCodeStyles';
import { buildPageStyles } from './printPageStyles';
import QR_ONLY_STICKER_STYLES from './styles/qr-only.css?raw';
import STANDARD_THERMAL_58X40_STYLES from './styles/thermal-58x40.css?raw';

export { byQrCount, resolvePageMargin } from './printPageStyles';

/**
 * Build the print stylesheet for the selected sticker layout.
 */
export function buildPrintStyles(ctx: PrintContext): string {
    // Cascade order shared by preview and print output.
    const compactThermal =
        ctx.isThermal && !ctx.isQrOnly && ctx.thermalRollSize === '58x40';
    return (
        buildPageStyles(ctx) +
        QR_ONLY_STICKER_STYLES +
        buildStickerHeaderStyles(ctx) +
        STICKER_IDENTITY_STYLES +
        buildStickerCodeStyles(ctx) +
        buildDetailStyles(ctx) +
        (compactThermal ? STANDARD_THERMAL_58X40_STYLES : '')
    );
}
