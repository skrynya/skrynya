import { resolveBarcodeType } from './printBarcodeMode';
import type {
    BarcodeType,
    PrintableEntity,
    StickerVariant,
    ThermalRollSize,
} from './types';

export interface ZplOptions {
    dpi?: 203 | 300;
    rollSize?: ThermalRollSize;
    variant?: StickerVariant;
    barcodeType?: BarcodeType;
    includeBarcode?: boolean;
    includeQr?: boolean;
    darkness?: number; // 0-30
}

const THERMAL_DIMENSIONS_MM: Record<
    ThermalRollSize,
    { width: number; height: number }
> = {
    '58x40': { width: 58, height: 40 },
    '58x30': { width: 58, height: 30 },
    '100x50': { width: 100, height: 50 },
    '100x150': { width: 100, height: 150 },
    '105': { width: 105, height: 75 },
};

/**
 * Generate ZPL (Zebra Programming Language) script for direct thermal label printing.
 */
export function generateZpl(
    items: PrintableEntity[],
    options: ZplOptions = {},
): string {
    const dpi = options.dpi ?? 203;
    const dotsPerMm = dpi === 300 ? 11.81 : 8; // 8 dots/mm for 203 DPI
    const roll = options.rollSize ?? '58x40';
    const dim = THERMAL_DIMENSIONS_MM[roll] ?? { width: 58, height: 40 };

    const widthDots = Math.round(dim.width * dotsPerMm);
    const heightDots = Math.round(dim.height * dotsPerMm);

    let zpl = '';

    for (const item of items) {
        const mode = resolveBarcodeType(
            item,
            options.variant ?? 'basic',
            options.barcodeType ?? 'both',
        );
        const includeBarcode = options.includeBarcode ?? mode !== 'qr';
        const includeQr = options.includeQr ?? mode !== 'code128';
        const title = (item.title || item.code || '').replace(/[\^~]/g, '');
        const code = (item.code || '').replace(/[\^~]/g, '');
        const url = (item.url || '').replace(/[\^~]/g, '');
        const typeName = item.type.toUpperCase();

        zpl += `^XA\n`;
        zpl += `^PW${widthDots}\n`;
        zpl += `^LL${heightDots}\n`;
        zpl += `^CI28\n`; // Unicode UTF-8 support

        if (options.darkness !== undefined) {
            zpl += `~SD${options.darkness}\n`;
        }

        // Outer border
        zpl += `^FO10,10^GB${widthDots - 20},${heightDots - 20},2^FS\n`;

        // Header banner (inverted block)
        const headerHeight = Math.round(dim.height * dotsPerMm * 0.18);
        zpl += `^FO12,12^GB${widthDots - 24},${headerHeight},${headerHeight}^FS\n`;
        zpl += `^FO20,16^A0N,${Math.round(headerHeight * 0.7)},${Math.round(headerHeight * 0.7)}^FR^FD${typeName}^FS\n`;

        // Layout depending on label size
        if (roll === '58x30' || roll === '58x40') {
            // Compact 58mm label layout
            const qrSize = Math.max(
                3,
                Math.min(6, Math.round(dotsPerMm * 0.4)),
            );
            const qrX = widthDots - Math.round(30 * dotsPerMm) - 15;

            // Title
            zpl += `^FO20,${headerHeight + 20}^A0N,24,24^FD${title.slice(0, 24)}^FS\n`;

            if (includeQr && url) {
                // QR code on the right
                zpl += `^FO${qrX},${headerHeight + 15}^BQN,2,${qrSize}^FDQA,${url}^FS\n`;
            }

            if (includeBarcode && code) {
                // Code 128 at the bottom
                const barcodeY = heightDots - Math.round(14 * dotsPerMm) - 15;
                zpl += `^FO20,${barcodeY}^BCN,${Math.round(10 * dotsPerMm)},Y,N,N^FD${code}^FS\n`;
            } else {
                zpl += `^FO20,${heightDots - 45}^A0N,22,22^FD${code}^FS\n`;
            }
        } else {
            // Larger 100mm+ label layout
            const qrSize = Math.max(
                4,
                Math.min(8, Math.round(dotsPerMm * 0.6)),
            );
            const qrX = widthDots - Math.round(40 * dotsPerMm) - 20;

            // Title (up to 2 lines)
            zpl += `^FO25,${headerHeight + 25}^A0N,32,32^FD${title.slice(0, 32)}^FS\n`;
            if (title.length > 32) {
                zpl += `^FO25,${headerHeight + 65}^A0N,26,26^FD${title.slice(32, 64)}^FS\n`;
            }

            // QR code on top right
            if (includeQr && url) {
                zpl += `^FO${qrX},${headerHeight + 20}^BQN,2,${qrSize}^FDQA,${url}^FS\n`;
            }

            // Barcode 128 across bottom
            if (includeBarcode && code) {
                const barcodeY = heightDots - Math.round(20 * dotsPerMm) - 20;
                zpl += `^FO25,${barcodeY}^BCN,${Math.round(16 * dotsPerMm)},Y,N,N^FD${code}^FS\n`;
            }
        }

        zpl += `^XZ\n\n`;
    }

    return zpl;
}

/**
 * Trigger download of raw .zpl file in browser.
 */
export function downloadZplFile(
    items: PrintableEntity[],
    options: ZplOptions = {},
    filename = 'stickers.zpl',
): void {
    const zplContent = generateZpl(items, options);
    const blob = new Blob([zplContent], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
