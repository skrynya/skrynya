import { describe, expect, it } from 'vite-plus/test';
import { itemNeedsQrCode } from '@/components/stickers/engine/printLayout';
import type {
    BarcodeType,
    PrintableEntity,
    StickerVariant,
} from '@/components/stickers/engine/types';

function item(overrides: Record<string, unknown> = {}): PrintableEntity {
    return {
        id: 1,
        url: 'https://example.test/items/1',
        ...overrides,
    } as PrintableEntity;
}

describe('itemNeedsQrCode', () => {
    const cases: Array<
        [string, PrintableEntity, StickerVariant, BarcodeType, boolean]
    > = [
        ['basic + QR', item(), 'basic', 'qr', true],
        ['basic + Code 128', item(), 'basic', 'code128', false],
        ['basic + Both', item(), 'basic', 'both', true],
        ['qr_only + QR', item(), 'qr_only', 'qr', true],
        ['qr_only + Code 128 global', item(), 'qr_only', 'code128', true],
        [
            'qr_only override inside template',
            item({ variantOverride: 'qr_only' }),
            'basic',
            'code128',
            true,
        ],
        [
            'barcode override Code 128',
            item({ barcodeTypeOverride: 'code128' }),
            'basic',
            'qr',
            false,
        ],
        [
            'barcode override QR over Code 128 global',
            item({ barcodeTypeOverride: 'qr' }),
            'basic',
            'code128',
            true,
        ],
        [
            'variant override basic + Code 128',
            item({ variantOverride: 'basic' }),
            'qr_only',
            'code128',
            false,
        ],
        [
            'variant override basic + QR',
            item({ variantOverride: 'basic' }),
            'qr_only',
            'qr',
            true,
        ],
    ];

    it.each(cases)('%s', (_name, entity, variant, barcodeType, expected) => {
        expect(itemNeedsQrCode(entity, variant, barcodeType)).toBe(expected);
    });
});
