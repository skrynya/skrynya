import type { SheetTemplateId } from './types';

export interface SheetTemplateDefinition {
    id: SheetTemplateId;
    nameKey: string;
    sublabel: string;
    cols: number;
    rows: number;
    capacity: number;
    widthMm: number;
    heightMm: number;
    marginTopMm: number;
    marginLeftMm: number;
    gapColMm: number;
    gapRowMm: number;
    hasCuttingLines: boolean;
}

export const SHEET_TEMPLATES: Record<SheetTemplateId, SheetTemplateDefinition> =
    {
        standard_cut: {
            id: 'standard_cut',
            nameKey: 'stickers.qr_template_standard_cut',
            sublabel: 'A4 • Лінії розрізу',
            cols: 0, // dynamic
            rows: 0,
            capacity: 0,
            widthMm: 0,
            heightMm: 0,
            marginTopMm: 8,
            marginLeftMm: 8,
            gapColMm: 5,
            gapRowMm: 3.5,
            hasCuttingLines: true,
        },
        avery_3474: {
            id: 'avery_3474',
            nameKey: 'stickers.qr_template_avery_3474',
            sublabel: '70 × 37 мм • 3×8 (24 шт.)',
            cols: 3,
            rows: 8,
            capacity: 24,
            widthMm: 70,
            heightMm: 37,
            marginTopMm: 0.5,
            marginLeftMm: 0,
            gapColMm: 0,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
        avery_l7163: {
            id: 'avery_l7163',
            nameKey: 'stickers.qr_template_avery_l7163',
            sublabel: '99.1 × 38.1 мм • 2×7 (14 шт.)',
            cols: 2,
            rows: 7,
            capacity: 14,
            widthMm: 99.1,
            heightMm: 38.1,
            marginTopMm: 15.1,
            marginLeftMm: 4.65,
            gapColMm: 2.5,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
        avery_l7166: {
            id: 'avery_l7166',
            nameKey: 'stickers.qr_template_avery_l7166',
            sublabel: '99.1 × 93.1 мм • 2×3 (6 шт.)',
            cols: 2,
            rows: 3,
            capacity: 6,
            widthMm: 99.1,
            heightMm: 93.1,
            marginTopMm: 8.5,
            marginLeftMm: 4.65,
            gapColMm: 2.5,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
        avery_l7169: {
            id: 'avery_l7169',
            nameKey: 'stickers.qr_template_avery_l7169',
            sublabel: '99.1 × 139 мм • 2×2 (4 шт.)',
            cols: 2,
            rows: 2,
            capacity: 4,
            widthMm: 99.1,
            heightMm: 139,
            marginTopMm: 9.5,
            marginLeftMm: 4.65,
            gapColMm: 2.5,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
        herma_4200: {
            id: 'herma_4200',
            nameKey: 'stickers.qr_template_herma_4200',
            sublabel: '105 × 42.3 мм • 2×7 (14 шт.)',
            cols: 2,
            rows: 7,
            capacity: 14,
            widthMm: 105,
            heightMm: 42.3,
            marginTopMm: 0,
            marginLeftMm: 0,
            gapColMm: 0,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
        herma_4676: {
            id: 'herma_4676',
            nameKey: 'stickers.qr_template_herma_4676',
            sublabel: '105 × 48 мм • 2×6 (12 шт.)',
            cols: 2,
            rows: 6,
            capacity: 12,
            widthMm: 105,
            heightMm: 48,
            marginTopMm: 4.5,
            marginLeftMm: 0,
            gapColMm: 0,
            gapRowMm: 0,
            hasCuttingLines: false,
        },
    };

export const SHEET_TEMPLATE_LIST = Object.values(SHEET_TEMPLATES);
