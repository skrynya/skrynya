import precutContainer from './styles/container-precut.css?raw';
import standardContainer from './styles/container-standard.css?raw';
import thermalContainer from './styles/container-thermal.css?raw';
import { QR_ONLY_DIMENSIONS } from './printStickerDimensions';
import stylesheet from './styles/sheet.css?raw';
import { renderPrintCss } from './renderPrintCss';
import thermalPageCss from './styles/thermal-page.css?raw';
import type { PrintContext } from './printLayoutTypes';
import type { QrOnlyCount } from './types';
import { SHEET_TEMPLATES } from './sheetTemplates';
import { buildFontSizeVariables } from './printTypographyStyles';

const SHEET_GRID_COLUMNS: Record<QrOnlyCount, number> = {
    '12': 3,
    '24': 4,
    '40': 5,
    '70': 7,
    thermal: 4,
};

const SHEET_GRID_GAPS: Record<QrOnlyCount, string> = {
    '12': '4mm 4mm',
    '24': '3.5mm 3.5mm',
    '40': '3mm 3mm',
    '70': '2.5mm 2.5mm',
    thermal: '3.5mm',
};

function resolvePageSize(ctx: PrintContext): string {
    if (!ctx.isThermal) return 'A4 portrait';
    return `${ctx.stickerWidth} ${ctx.stickerHeight}`;
}

export function resolvePageMargin(ctx: PrintContext): string {
    if (ctx.isThermal) return '0';
    if (ctx.sheetTemplate && ctx.sheetTemplate !== 'standard_cut') return '0';
    return ctx.isQrOnly ? '6mm' : '8mm';
}

export function resolveContainerLayout(ctx: PrintContext): string {
    const tpl =
        ctx.sheetTemplate && ctx.sheetTemplate !== 'standard_cut'
            ? SHEET_TEMPLATES[ctx.sheetTemplate]
            : undefined;

    if (tpl && tpl.cols > 0) {
        return renderPrintCss(precutContainer, {
            columns: String(tpl.cols),
            rows: String(tpl.rows),
            width: `${tpl.widthMm}mm`,
            height: `${tpl.heightMm}mm`,
            'row-gap': `${tpl.gapRowMm}mm`,
            'column-gap': `${tpl.gapColMm}mm`,
            'margin-top': `${tpl.marginTopMm}mm`,
            'margin-left': `${tpl.marginLeftMm}mm`,
        });
    }

    return ctx.isThermal ? thermalContainer : standardContainer;
}

/** Common page setup, print reset and sheet grids. */
export function buildSheetStyles(ctx: PrintContext): string {
    const thermalPageStyles = ctx.isThermal ? thermalPageCss : '';
    const gridSize =
        QR_ONLY_DIMENSIONS[ctx.qrCount === 'thermal' ? '24' : ctx.qrCount];
    return renderPrintCss(stylesheet, {
        'font-size-variables': buildFontSizeVariables(ctx),
        'page-size': resolvePageSize(ctx),
        'page-margin': resolvePageMargin(ctx),
        'thermal-page': thermalPageStyles,
        'sheet-columns': String(SHEET_GRID_COLUMNS[ctx.qrCount]),
        'sheet-width': gridSize.width,
        'sheet-row-height': gridSize.height,
        'sheet-gap': SHEET_GRID_GAPS[ctx.qrCount],
    });
}
