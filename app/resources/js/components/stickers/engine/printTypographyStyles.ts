import type { PrintContext } from './printLayoutTypes';
import type { QrOnlyCount } from './types';
import { SHEET_TEMPLATES } from './sheetTemplates';

/**
 * Pick a value by QR-only sheet density (stickers per A4 page).
 */
export function byQrCount(
    qrCount: QrOnlyCount,
    values: { '70': string; '40': string; '12': string; other: string },
): string {
    if (qrCount === '70') return values['70'];
    if (qrCount === '40') return values['40'];
    if (qrCount === '12') return values['12'];
    return values.other;
}

/**
 * Pick a value by the selected sticker size.
 */
export function bySize(
    ctx: PrintContext,
    values: { small: string; large: string; other: string },
): string {
    if (ctx.isSmall) return values.small;
    if (ctx.isLarge) return values.large;
    return values.other;
}

/**
 * CSS custom properties controlling typography across stickers.
 */
export function buildFontSizeVariables(ctx: PrintContext): string {
    const { qrCount, isQrOnly } = ctx;
    const isTemplate = Boolean(
        ctx.sheetTemplate && ctx.sheetTemplate !== 'standard_cut',
    );
    const tpl = isTemplate ? SHEET_TEMPLATES[ctx.sheetTemplate!] : null;

    // When a pre-cut sheet template is active, scale typography based on label dimensions
    const effectiveCtx =
        isTemplate && tpl
            ? {
                  ...ctx,
                  isSmall: tpl.heightMm < 40,
                  isLarge: tpl.heightMm >= 70,
              }
            : ctx;

    const codeSize = isQrOnly
        ? byQrCount(qrCount, {
              '70': '6.5px',
              '40': '7.5px',
              '12': '11px',
              other: '9px',
          })
        : bySize(effectiveCtx, {
              small: '11px',
              large: '18px',
              other: '14.5px',
          });
    const titleSize = isQrOnly
        ? byQrCount(qrCount, {
              '70': '5px',
              '40': '6px',
              '12': '8px',
              other: '7px',
          })
        : bySize(effectiveCtx, {
              small: '8px',
              large: '12.5px',
              other: '10.5px',
          });
    const brandSize = isQrOnly
        ? byQrCount(qrCount, {
              '70': '4.5px',
              '40': '5.5px',
              '12': '7.5px',
              other: '6.5px',
          })
        : bySize(effectiveCtx, {
              small: '7.5px',
              large: '12px',
              other: '10px',
          });
    const typeSize = isQrOnly
        ? byQrCount(qrCount, {
              '70': '4.5px',
              '40': '5.5px',
              '12': '7px',
              other: '6px',
          })
        : bySize(effectiveCtx, {
              small: '6.5px',
              large: '9.5px',
              other: '8px',
          });
    const subcodeSize = byQrCount(qrCount, {
        '70': '5px',
        '40': '5.5px',
        '12': '7.5px',
        other: '6.5px',
    });

    return `
    --code-size: ${codeSize};
    --title-size: ${titleSize};
    --brand-size: ${brandSize};
    --type-size: ${typeSize};
    --subcode-size: ${subcodeSize};
    --stats-size: ${bySize(effectiveCtx, { small: '7px', large: '10.5px', other: '9px' })};
    --loc-size: ${bySize(effectiveCtx, { small: '7px', large: '10.5px', other: '9px' })};
    --section-title-size: ${bySize(effectiveCtx, { small: '6.5px', large: '9.5px', other: '8px' })};
    --row-size: ${bySize(effectiveCtx, { small: '6.5px', large: '9.5px', other: '8px' })};
    --nested-size: ${bySize(effectiveCtx, { small: '6px', large: '9px', other: '7.5px' })};
    --badge-size: ${bySize(effectiveCtx, { small: '5.5px', large: '8.5px', other: '7px' })};
    --more-size: ${bySize(effectiveCtx, { small: '5.5px', large: '8.5px', other: '7px' })};
    --footer-size: ${bySize(effectiveCtx, { small: '6px', large: '9px', other: '7.5px' })};
    `;
}
