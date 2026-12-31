import { describe, expect, it, vi } from 'vite-plus/test';
import {
    calculateQrDistribution,
    calculateSheetPageStats,
    computeAutoFilledItems,
    partitionItemsIntoPages,
    resolveStickerLayout,
    type PrintOptions,
} from '@/components/stickers/engine/printLayout';
import { generatePrintPayload } from '@/components/stickers/engine/printPayload';
import type {
    PrintableEntity,
    PrintTemplate,
    QrOnlyCount,
    SheetTemplateId,
    StickerSize,
    StickerVariant,
    ThermalRollSize,
} from '@/components/stickers/engine/types';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    trans_choice: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

function options(overrides: Partial<PrintOptions> = {}): PrintOptions {
    return {
        variant: 'basic',
        size: 'medium',
        qrCount: '24',
        colorSchema: 'monochrome',
        showEan: false,
        qrMap: {},
        printDate: '2026-01-15',
        ...overrides,
    };
}

function sticker(
    id: number,
    overrides: Partial<PrintableEntity> = {},
): PrintableEntity {
    return {
        id,
        type: 'item',
        title: `Test label ${id}`,
        code: `CODE-${id}`,
        url: `https://example.test/stickers/${id}`,
        entity: {},
        ...overrides,
    };
}

function stickers(count: number): PrintableEntity[] {
    return Array.from({ length: count }, (_, i) => sticker(i + 1));
}

function ids(pages: PrintableEntity[][]): Array<Array<string | number>> {
    return pages.map((page) => page.map(({ id }) => id));
}

const standardSizes: Array<
    [StickerSize, StickerVariant, number, string, string]
> = [
    ['small', 'basic', 18, '59mm', '38mm'],
    ['small', 'middle', 12, '59mm', '56mm'],
    ['small', 'full', 9, '59mm', '76mm'],
    ['medium', 'basic', 10, '91mm', '48mm'],
    ['medium', 'middle', 6, '91mm', '68mm'],
    ['medium', 'full', 4, '91mm', '94mm'],
    ['large', 'basic', 4, '185mm', '54mm'],
    ['large', 'middle', 3, '185mm', '82mm'],
    ['large', 'full', 2, '185mm', '112mm'],
];

const qrSizes: Array<[QrOnlyCount, number, string, string]> = [
    ['12', 12, '58mm', '58mm'],
    ['24', 24, '43mm', '40mm'],
    ['40', 40, '34mm', '30mm'],
    ['70', 70, '24mm', '24mm'],
];

const preCutSheets: Array<[SheetTemplateId, number]> = [
    ['avery_3474', 24],
    ['avery_l7163', 14],
    ['avery_l7166', 6],
    ['avery_l7169', 4],
    ['herma_4200', 14],
    ['herma_4676', 12],
];

function expectBoundaries(capacity: number, layoutOptions: PrintOptions): void {
    const cases: Array<[number, number[]]> = [
        [0, []],
        [1, [1]],
        [capacity - 1, capacity === 1 ? [] : [capacity - 1]],
        [capacity, [capacity]],
        [capacity + 1, [capacity, 1]],
        [2 * capacity + 1, [capacity, capacity, 1]],
    ];

    for (const [count, expectedPageLengths] of cases) {
        const labels = stickers(count);
        const expectedIds = labels.map(({ id }) => id);
        const pages = partitionItemsIntoPages(labels, layoutOptions);

        expect(
            pages.map((page) => page.length),
            `${count} labels`,
        ).toEqual(expectedPageLengths);
        expect(ids(pages).flat(), `${count} labels in input order`).toEqual(
            expectedIds,
        );
        expect(
            labels.map(({ id }) => id),
            'original label order',
        ).toEqual(expectedIds);
    }
}

describe('physical sticker pagination', () => {
    it.each(standardSizes)(
        'keeps %s/%s dimensions and label order at A4 page boundaries',
        (size, variant, capacity, width, height) => {
            const printOptions = options({
                size,
                variant,
                sheetTemplate: 'standard_cut',
            });

            expect(resolveStickerLayout(printOptions)).toMatchObject({
                stickerWidth: width,
                stickerHeight: height,
            });
            expectBoundaries(capacity, printOptions);
        },
    );

    it.each(qrSizes)(
        'keeps QR-%s dimensions and label order at A4 page boundaries',
        (qrCount, capacity, width, height) => {
            const printOptions = options({
                variant: 'qr_only',
                qrCount,
                qrQuantityMode: 'custom',
                qrCustomCount: 1,
            });

            expect(resolveStickerLayout(printOptions)).toMatchObject({
                stickerWidth: width,
                stickerHeight: height,
            });
            expectBoundaries(capacity, printOptions);
        },
    );

    it.each(preCutSheets)(
        'fills %s to its own grid capacity',
        (sheetTemplate, capacity) => {
            expectBoundaries(capacity, options({ sheetTemplate }));
        },
    );

    it('reserves sheet offsets and skipped slots across page boundaries without counting them as stickers', () => {
        const labels = stickers(13);
        const printOptions = options({
            sheetTemplate: 'avery_l7163',
            startOffset: 2,
            skippedSlots: [3, 13],
        });
        const pages = partitionItemsIntoPages(labels, printOptions);

        expect(ids(pages)).toEqual([
            [
                '__blank__0',
                '__blank__1',
                1,
                '__blank__3',
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                '__blank__13',
            ],
            [11, 12, 13],
        ]);
        expect(
            pages[0]
                .filter(({ entity }) => entity.isBlankSlot)
                .map(({ entity }) => entity.slotIndex),
        ).toEqual([0, 1, 3, 13]);
        expect(
            calculateSheetPageStats(
                labels,
                'basic',
                'medium',
                '24',
                'custom',
                1,
                printOptions,
            ),
        ).toMatchObject({
            totalPages: 2,
            totalStickers: 13,
        });
    });

    it('packs mixed sizes and variants without reordering entities or splitting rows', () => {
        const labels = [
            sticker(1, { sizeOverride: 'large', variantOverride: 'full' }),
            sticker(2, { sizeOverride: 'large', variantOverride: 'full' }),
            sticker(3),
            sticker(4, { sizeOverride: 'small' }),
            sticker(5, { variantOverride: 'qr_only' }),
            sticker(6, { sizeOverride: 'small' }),
        ];

        expect(ids(partitionItemsIntoPages(labels, options()))).toEqual([
            [1, 2],
            [3, 4, 5, 6],
        ]);
    });

    const thermalSizes: Array<
        [ThermalRollSize, StickerVariant, string, string]
    > = [
        ['105', 'middle', '105mm', '75mm'],
        ['58x40', 'basic', '58mm', '40mm'],
        ['58x30', 'basic', '58mm', '30mm'],
        ['100x50', 'full', '100mm', '50mm'],
        ['100x150', 'full', '100mm', '150mm'],
    ];

    it.each(thermalSizes)(
        'keeps one %s thermal label per page and ignores sheet-only offsets',
        (thermalRollSize, variant, width, height) => {
            const printOptions = options({
                size: 'thermal',
                thermalRollSize,
                variant,
                startOffset: 2,
                skippedSlots: [1, 4],
            });

            expect(resolveStickerLayout(printOptions)).toMatchObject({
                stickerWidth: width,
                stickerHeight: height,
                isThermal: true,
            });
            expectBoundaries(1, printOptions);
        },
    );
});

describe('sticker copies and auto-fill', () => {
    it('shares a 24-slot QR page between two half-page sets', () => {
        expect(calculateQrDistribution(2, '24', 'half')).toEqual({
            copiesByItem: [12, 12],
            totalStickers: 24,
            totalPages: 1,
        });
        expect(calculateQrDistribution(2, '24', 'full')).toEqual({
            copiesByItem: [24, 24],
            totalStickers: 48,
            totalPages: 2,
        });
    });

    it('carries QR copies in order onto the next page after its starting offset', () => {
        const printOptions = options({
            variant: 'qr_only',
            qrCount: '12',
            qrQuantityMode: 'custom',
            qrCustomCount: 6,
            startOffset: 2,
        });

        expect(ids(partitionItemsIntoPages(stickers(2), printOptions))).toEqual(
            [
                ['__blank__0', '__blank__1', 1, 1, 1, 1, 1, 1, 2, 2, 2, 2],
                [2, 2],
            ],
        );
    });

    it('applies each entity’s copy count before placing labels on the thermal roll', () => {
        const labels = [
            sticker(1, { copies: 2 }),
            sticker(2),
            sticker(3, { copies: 3 }),
        ];
        const printOptions = options({ size: 'thermal', autoFillSheet: true });
        const expanded = computeAutoFilledItems(labels, printOptions);

        expect(ids(partitionItemsIntoPages(expanded, printOptions))).toEqual([
            [1],
            [1],
            [2],
            [3],
            [3],
            [3],
        ]);
    });

    it('fills only the remaining slots of a pre-cut sheet after the starting offset', () => {
        const labels = stickers(2);
        const printOptions = options({
            sheetTemplate: 'avery_l7169',
            autoFillSheet: true,
            startOffset: 1,
        });
        const expanded = computeAutoFilledItems(labels, printOptions);

        expect(ids(partitionItemsIntoPages(expanded, printOptions))).toEqual([
            ['__blank__0', 1, 2, 1],
        ]);
    });

    it('expands template parts in recipe order for each copy before moving to the next entity', () => {
        const labels = [sticker(1, { copies: 2 }), sticker(2)];
        const template: PrintTemplate = {
            id: 1,
            name: 'Synthetic mixed recipe',
            printer_type: 'standard',
            color_schema: 'monochrome',
            barcode_type: 'both',
            items_config: [
                {
                    id: 'qr',
                    variant: 'qr_only',
                    size: 'small',
                    qr_count: '12',
                    copies: 1,
                },
                {
                    id: 'code',
                    variant: 'basic',
                    size: 'medium',
                    barcode_type: 'code128',
                    copies: 2,
                },
            ],
            is_default: false,
            is_system: false,
        };
        const expanded = computeAutoFilledItems(labels, options(), template);

        expect(expanded.map(({ id }) => id)).toEqual([
            '1_tpl_qr_0_0',
            '1_tpl_code_0_0',
            '1_tpl_code_0_1',
            '1_tpl_qr_1_0',
            '1_tpl_code_1_0',
            '1_tpl_code_1_1',
            '2_tpl_qr_0_0',
            '2_tpl_code_0_0',
            '2_tpl_code_0_1',
        ]);
        expect(expanded[0]).toMatchObject({
            copies: 1,
            variantOverride: 'qr_only',
            qrCountOverride: '12',
        });
        expect(expanded[1]).toMatchObject({
            copies: 1,
            variantOverride: 'basic',
            barcodeTypeOverride: 'code128',
        });
    });
});

describe('printable payload', () => {
    it('does not produce a printable document for zero stickers', () => {
        expect(generatePrintPayload([], options())).toBeNull();
    });

    it('renders 100 independent QR labels in order with a partial last page', () => {
        const labels = stickers(100);
        const expectedIds = labels.map(({ id }) => Number(id));
        const qrMap = Object.fromEntries(
            labels.map(({ url, id }) => [
                url,
                {
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 4" data-qr-fixture-id="${id}"><rect width="4" height="4"/></svg>`,
                    dataUri: '',
                },
            ]),
        );
        const payload = generatePrintPayload(
            labels,
            options({
                variant: 'qr_only',
                qrCount: '24',
                qrQuantityMode: 'custom',
                qrCustomCount: 1,
                qrMap,
            }),
        );
        const pages = (payload?.bodyContentHtml ?? '')
            .split('<div class="sheet-page">')
            .slice(1);
        const printedIds = pages.map((page) =>
            Array.from(page.matchAll(/data-qr-fixture-id="(\d+)"/g), ([, id]) =>
                Number(id),
            ),
        );

        expect(printedIds.map((page) => page.length)).toEqual([
            24, 24, 24, 24, 4,
        ]);
        expect(printedIds.flat()).toEqual(expectedIds);
        expect(labels.map(({ id }) => id)).toEqual(expectedIds);
    });

    it('keeps physical pre-cut sheet dimensions and renders blank slots without a label', () => {
        const payload = generatePrintPayload(
            stickers(1),
            options({ sheetTemplate: 'avery_l7163', startOffset: 2 }),
        );

        expect(payload?.printStyles).toMatch(
            /@page\s*\{\s*size: A4 portrait;\s*margin: 0;/,
        );
        expect(payload?.printStyles).toContain(
            'grid-template-columns: repeat(2, 99.1mm)',
        );
        expect(payload?.printStyles).toContain(
            'grid-template-rows: repeat(7, 38.1mm)',
        );
        expect(payload?.printStyles).toContain('padding-top: 15.1mm');
        expect(payload?.printStyles).toContain('padding-left: 4.65mm');
        expect(
            payload?.bodyContentHtml.match(/class="sticker is-blank-slot"/g),
        ).toHaveLength(2);
        expect(
            payload?.bodyContentHtml.match(/data-item-index="/g),
        ).toHaveLength(1);
    });

    it('emits 50 × 50 mm thermal CSS and the requested QR copies in HTML', () => {
        const payload = generatePrintPayload(
            stickers(2),
            options({
                variant: 'qr_only',
                qrCount: 'thermal',
                qrQuantityMode: 'custom',
                qrCustomCount: 2,
            }),
        );

        expect(payload?.printStyles).toMatch(
            /@page\s*\{\s*size: 50mm 50mm;\s*margin: 0;/,
        );
        expect(
            Array.from(
                (payload?.bodyContentHtml ?? '').matchAll(
                    /data-item-index="(\d+)"/g,
                ),
                ([, index]) => index,
            ),
        ).toEqual(['0', '0', '1', '1']);
    });
});
