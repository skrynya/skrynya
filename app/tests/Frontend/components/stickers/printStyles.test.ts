import { expect, it } from 'vite-plus/test';
import {
    createPrintContext,
    type PrintOptions,
} from '@/components/stickers/engine/printLayout';
import { buildPrintStyles } from '@/components/stickers/engine/printStyles';

// The extracted styles matched the original bytes before CSS formatting.
// These baselines include repository CSS formatting; keep the full cascade stable.
const cases: Array<[string, Partial<PrintOptions>, string]> = [
    [
        'A4 small basic',
        { size: 'small' },
        '7a7206b8ce35357e0c82110afcd61af35a01b466700df8c9cea264db2d88eef2',
    ],
    [
        'A4 medium middle',
        { variant: 'middle' },
        'f6dc5990d816175c62b2ccef663d565e87ecdf45fe9909deaf48dedf78ba84c4',
    ],
    [
        'A4 large full',
        { size: 'large', variant: 'full' },
        '99bb711e4347b6657e87dc9610ced13b8aad6bb44b83057bf15a51362510b4ba',
    ],
    [
        'A4 adaptive mixed',
        { size: 'adaptive', variant: 'adaptive' },
        'bcb21701c4f36f053d84e9bf5c134449373ee345940cc032001dc23a4693e89c',
    ],
    [
        'A4 standard-cut',
        { sheetTemplate: 'standard_cut' },
        'bcb21701c4f36f053d84e9bf5c134449373ee345940cc032001dc23a4693e89c',
    ],
    [
        'Avery compact',
        { sheetTemplate: 'avery_3474' },
        '227c8ab23962e76f8be52031f87ba9fb2d87cea8ff94d151ca238a411228d916',
    ],
    [
        'Avery L7163',
        { sheetTemplate: 'avery_l7163', variant: 'middle' },
        '37f4805f19fe539c88fcdc064db09401afa14842fe5baa18ab5d529cb80f5fa1',
    ],
    [
        'Avery large',
        { sheetTemplate: 'avery_l7169', variant: 'full' },
        '160eeff9c4cbce43d7c74133f7121fea71d4759a831c23b5443e9109fd272bfd',
    ],
    [
        'QR A4 12',
        { variant: 'qr_only', qrCount: '12' },
        'c1fc2cd920eb884bc283beb60bb01475e8f292a7f18926342000e83f259acbef',
    ],
    [
        'QR A4 24',
        { variant: 'qr_only', qrCount: '24' },
        'd08826879bba949bcc11b4f6e5ae49c4eb8c1139bdff9331d992b4ebcb095e8f',
    ],
    [
        'QR A4 40',
        { variant: 'qr_only', qrCount: '40' },
        'a31beedcb5cc456f566acbaf9a4353efad9f47b743251a9885fcc3e076ca4b41',
    ],
    [
        'QR A4 70',
        { variant: 'qr_only', qrCount: '70' },
        '864358117635882b67818631df088131d9771a6720ee4409f23565b58c357e70',
    ],
    [
        'QR thermal',
        { variant: 'qr_only', qrCount: 'thermal' },
        'bd571c572a4eb50e24cfc74eded985068d4fd57f7ab76fff1823e16e0f66e55c',
    ],
    [
        'Thermal 58×40 detailed',
        { size: 'thermal', thermalRollSize: '58x40', variant: 'full' },
        '4bdc04d01b2b615f4bb52159b0db7cb62e0a6358e0066abf8e1c5e4a0725ffd5',
    ],
    [
        'Thermal 100×150 detailed',
        { size: 'thermal', thermalRollSize: '100x150', variant: 'full' },
        '06429e5b565793e9c16bffd131e6963a33e68d1bcbb1df8e396193d7be398d4b',
    ],
];

it.each(cases)(
    'preserves the print stylesheet bytes for %s',
    async (_, overrides, expectedHash) => {
        const options: PrintOptions = {
            variant: 'basic',
            size: 'medium',
            qrCount: '24',
            colorSchema: 'monochrome',
            showEan: false,
            qrMap: {},
            printDate: '2026-02-06',
            ...overrides,
        };

        const css = buildPrintStyles(createPrintContext(options));
        const hash = await globalThis.crypto.subtle.digest(
            'SHA-256',
            new TextEncoder().encode(css),
        );
        const hex = Array.from(new Uint8Array(hash), (byte) =>
            byte.toString(16).padStart(2, '0'),
        ).join('');

        expect(css).not.toMatch(/var\(--print-|@print:/);
        expect(hex).toBe(expectedHash);
    },
);
