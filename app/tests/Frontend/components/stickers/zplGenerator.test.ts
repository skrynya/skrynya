import { describe, expect, it } from 'vite-plus/test';
import type {
    BarcodeType,
    PrintableEntity,
} from '@/components/stickers/engine/types';
import { generateZpl } from '@/components/stickers/engine/zplGenerator';

const item: PrintableEntity = {
    id: 1,
    type: 'item',
    title: 'Sample',
    code: 'ITEM-1',
    url: '/items/1',
    entity: {},
};

describe('thermal ZPL export', () => {
    const modes: Array<[BarcodeType, boolean, boolean]> = [
        ['qr', true, false],
        ['code128', false, true],
        ['both', true, true],
    ];

    it.each(modes)(
        'uses the selected %s mode on both roll layouts',
        (barcodeType, qr, barcode) => {
            for (const rollSize of ['58x40', '100x50'] as const) {
                const output = generateZpl([item], { barcodeType, rollSize });
                expect(output.includes('^BQN')).toBe(qr);
                expect(output.includes('^BCN')).toBe(barcode);
            }
        },
    );

    it('honors each template override in order, with QR-only taking precedence', () => {
        const output = generateZpl(
            [
                { ...item, barcodeTypeOverride: 'code128' },
                {
                    ...item,
                    variantOverride: 'qr_only',
                    barcodeTypeOverride: 'code128',
                },
                { ...item, barcodeTypeOverride: 'both' },
            ],
            { barcodeType: 'qr' },
        );
        expect(output.match(/\^B[QC]N/g)).toEqual([
            '^BCN',
            '^BQN',
            '^BQN',
            '^BCN',
        ]);
    });

    it('retains QR-only mode for a standalone sticker even with a global Code 128 choice', () => {
        const output = generateZpl([item], {
            variant: 'qr_only',
            barcodeType: 'code128',
        });
        expect(output).toContain('^BQN');
        expect(output).not.toContain('^BCN');
    });

    it('keeps the original defaults and explicit flag overrides for direct callers', () => {
        expect(generateZpl([item]).match(/\^B[QC]N/g)).toEqual([
            '^BQN',
            '^BCN',
        ]);
        expect(
            generateZpl([item], { includeQr: false, includeBarcode: false }),
        ).not.toMatch(/\^B[QC]N/);
    });
});
