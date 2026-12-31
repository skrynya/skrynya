import { expect, it, vi } from 'vite-plus/test';
import {
    createPrintContext,
    type PrintOptions,
} from '@/components/stickers/engine/printLayout';
import {
    escapeHtml,
    renderQrOnlySticker,
    renderStandardSticker,
} from '@/components/stickers/engine/stickerHtml';
import type { PrintableEntity } from '@/components/stickers/engine/types';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string, args?: Record<string, unknown>) =>
        args ? key + JSON.stringify(args) : key,
    trans_choice: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

const image = '/media/example.png';
const childItems: Array<{
    id: number;
    name: string;
    quantity: number;
    unit_of_measurement: { name: string; short_name: string };
    code?: string;
    serial_number?: string;
    ean?: string;
    image?: string;
}> = Array.from({ length: 9 }, (_, i) => ({
    id: 100 + i,
    name: 'Cable <&> ' + i,
    quantity: i + 0.5,
    unit_of_measurement: { name: 'Meter', short_name: 'm' },
    ...(i % 2
        ? { serial_number: 'SN-"A&' + i, ean: '1234567890123', image }
        : { code: '#123' }),
}));
const children = Array.from({ length: 10 }, (_, i) => ({
    id: 500 + i,
    code: 'BOX-' + i,
    friendly_name: 'Child & ' + i,
    ...(i % 2 ? { image } : {}),
    items: childItems,
}));
const item: PrintableEntity = {
    id: 1,
    type: 'item',
    title: 'Laptop "<&>"',
    code: 'MODEL-1',
    url: '/items/1',
    image,
    parentInfo: 'Room <3',
    entity: {
        ean: '1234567890123',
        total_quantity: 3,
        unit_of_measurement: { name: 'Pieces', short_name: 'pc' },
    },
};
const container: PrintableEntity = {
    id: 2,
    type: 'container',
    title: 'Storage <One>',
    code: 'BOX-2',
    url: '/containers/2',
    parentInfo: 'Closet',
    entity: {
        children,
        items: childItems,
        items_count: 9,
        total_containers_count: 10,
    },
};
const compactContainer = {
    ...container,
    entity: {
        children: [],
        items: childItems.slice(0, 3).map(({ image, ean, ...rest }) => {
            void image;
            void ean;
            return rest;
        }),
        items_count: 3,
    },
};
const shelf: PrintableEntity = {
    ...container,
    type: 'shelf',
    code: 'SHELF-1',
    entity: { containers: children, items: childItems },
};
const blank: PrintableEntity = { ...item, entity: { isBlankSlot: true } };
const room: PrintableEntity = {
    ...item,
    type: 'room',
    entity: { room_number: '12', friendly_name: 'Office & Store' },
};
const qrMap = {
    [item.url]: { svg: '<svg><defs><mask id="qr"/></defs></svg>', dataUri: '' },
    [container.url]: {
        svg: '<svg><rect width="10" height="10"/></svg>',
        dataUri: '',
    },
};
const base: PrintOptions = {
    variant: 'basic',
    size: 'medium',
    qrCount: '24',
    colorSchema: 'type_colored',
    showEan: true,
    qrMap,
    printDate: '2026-12-30',
    accentColors: { container: '#126789' },
};

const cases: Array<[string, PrintableEntity, Partial<PrintOptions>]> = [
    [
        'basic image left with masked QR',
        item,
        { showImage: true, imagePosition: 'left' },
    ],
    [
        'basic image right and both barcodes',
        item,
        { showImage: true, imagePosition: 'right', barcodeType: 'both' },
    ],
    [
        'image top with 1D barcode',
        item,
        { showImage: true, imagePosition: 'top', barcodeType: 'code128' },
    ],
    [
        'hidden fields and footer',
        item,
        {
            visibleFields: {
                title: false,
                code: false,
                quantity: false,
                location: false,
                date: false,
                parent: false,
            },
            customFooterNote: 'Note <&>',
        },
    ],
    [
        'large full nested container',
        container,
        {
            variant: 'full',
            size: 'large',
            showImage: true,
            imagePrintTarget: 'items',
        },
    ],
    [
        'small middle nested container',
        container,
        { variant: 'middle', size: 'small' },
    ],
    [
        'thermal full nested container',
        container,
        { variant: 'full', size: 'thermal', thermalRollSize: '58x40' },
    ],
    [
        'full shelf with truncated children and items',
        shelf,
        { variant: 'full', size: 'medium', showImage: true },
    ],
    [
        'compact thermal container',
        compactContainer,
        {
            variant: 'full',
            size: 'thermal',
            thermalRollSize: '58x40',
            customFooterNote: 'Note',
        },
    ],
    [
        'compact thermal basic',
        item,
        { size: 'thermal', thermalRollSize: '58x40' },
    ],
    [
        'precut small container',
        container,
        { variant: 'full', sheetTemplate: 'avery_3474' },
    ],
    [
        'precut large container',
        container,
        { variant: 'full', sheetTemplate: 'avery_l7169' },
    ],
    ['blank standard slot', blank, {}],
    ['blank precut slot', blank, { sheetTemplate: 'avery_l7163' }],
    ['room without qr', room, { qrMap: {} }],
    ...(['12', '24', '40', '70', 'thermal'] as const).map(
        (qrCount): [string, PrintableEntity, Partial<PrintOptions>] => [
            `QR ${qrCount}`,
            item,
            { qrCount, variant: 'qr_only' },
        ],
    ),
    [
        'QR with data URI',
        item,
        {
            variant: 'qr_only',
            qrMap: {
                [item.url]: { svg: '', dataUri: 'data:image/png;base64,AAAA' },
            },
        },
    ],
    ['QR without image', item, { variant: 'qr_only', qrMap: {} }],
];

// Baselines recorded from the pre-refactor renderer.
const expected: Record<string, string> = {
    'basic image left with masked QR':
        '3cb836d629708300f9c8c67a3d46fde77170fcbb236bb6dd73ff2318b144f4fb',
    'basic image right and both barcodes':
        '7f7dc040277c07ab6befd3c9a0f95c7eacf9d36a54b1d590e9a298deab56d427',
    'image top with 1D barcode':
        '81ac6ee2af2fba2e52911fe91ee065c03b3d2438f683921768115853c46d02ab',
    'hidden fields and footer':
        '99724e8cf83f5729b1e2caa0c22256fa214ae5b3bb52957840a6f3ddf9a02505',
    'large full nested container':
        '382ece1f5c6b93cc73df57864059ecba427c90f3203db16cd98b42ae2d98e1b1',
    'small middle nested container':
        '3c273706fe4685d9d7d7a2b7f8aaf9d1963b634622cd49480985ed8a2bdd99d3',
    'thermal full nested container':
        'f965b7ea5c97245423b35830f3aa340039d767bf70b7840ba81e00bc289ccff1',
    'full shelf with truncated children and items':
        '1dbf420894cb8ec1a15d4243a382288b35e0326e5ed6d03ff864a9a249371f6a',
    'compact thermal container':
        '92cb8cd1b1e772a4f8c9147806cfdff9b5c83e5e19ef2e55dedfb98d70ed1373',
    'compact thermal basic':
        'a96be79e75a22dd0a5d73302cbf6e4bc8017864903fbc0ca7eca853e4dddfaf7',
    'precut small container':
        '5fc950cf65e5cb8b097ee0d1883b2097159612b2369e3a84aa144924d14a54d0',
    'precut large container':
        '423837662abaa8b35f9de70801328dad45e27451b1a2c57e5bcdd498506c37b8',
    'blank standard slot':
        'cc859b763463defd51a1ebc44d1b2728ff695c54f9391f06023b84c03997a1e0',
    'blank precut slot':
        'b0c3011943599734f86ef688e3fa11e1653f06d41833f16f311d71a23140002f',
    'room without qr':
        '5644c30aeef518bfb5245f16b675b5f4896812c91ae55487fb3104b3a2b28b7b',
    'QR 12': '49a36ae0349ac52a713e81753ac98f7182a36960c4e39cc71a57c494cc2c0623',
    'QR 24': 'ecedd0ef9d20077072d26f5a1d8bd482600f790f11c6752c5a53acafb26506a3',
    'QR 40': 'c034731aab4f1f7162f3caf4c2c05ea1f6f03081f580d190931a9f3f76203487',
    'QR 70': '7b7ff9dee56fe57e9c7345f1c3930677b3347fc0e9f12c944864513bbf8bcb7e',
    'QR thermal':
        '411ac7d7b49f8307eb0729d82aa2e9a1a90e83bbe7c5be376a8a514fffab97b9',
    'QR with data URI':
        '136d4ec1ab5c346f631733931445585fa55c02a6c083a8e60bdbf9ebbacf3f9d',
    'QR without image':
        'c6ea4b63e8d5280e30cde30a1cca5d3644576367f0a0ec78a8ab9dabb519fddb',
};

it.each(cases)(
    'preserves rendered HTML for %s',
    async (name, entity, overrides) => {
        const ctx = createPrintContext({ ...base, ...overrides });
        const html = ctx.isQrOnly
            ? renderQrOnlySticker(entity, ctx, 3)
            : renderStandardSticker(entity, ctx, 3);
        const digest = await crypto.subtle.digest(
            'SHA-256',
            new TextEncoder().encode(html),
        );
        const hex = Array.from(new Uint8Array(digest), (byte) =>
            byte.toString(16).padStart(2, '0'),
        ).join('');
        expect(hex).toBe(expected[name]);
        expect(html).toContain('class="sticker');
    },
);

it('escapes markup and attribute quotes', () => {
    expect(escapeHtml('<a href="x">A&B\'</a>')).toBe(
        '&lt;a href=&quot;x&quot;&gt;A&amp;B&#39;&lt;/a&gt;',
    );
});
