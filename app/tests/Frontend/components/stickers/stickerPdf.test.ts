import { expect, it, vi } from 'vite-plus/test';
import { generatePrintPayload } from '@/components/stickers/engine/printPayload';
import type { PrintOptions } from '@/components/stickers/engine/printLayout';
import {
    paperPixels,
    renderStickerPdf,
} from '@/components/stickers/engine/stickerPdf';
import type { PrintableEntity } from '@/components/stickers/engine/types';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    trans_choice: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

const items: PrintableEntity[] = Array.from({ length: 10 }, (_, i) => ({
    id: i + 1,
    type: 'item',
    title: `Item ${i + 1}`,
    code: `CODE-${i + 1}`,
    url: `https://example.test/${i + 1}`,
    entity: {},
}));
const options: PrintOptions = {
    variant: 'basic',
    size: 'large',
    qrCount: '24',
    colorSchema: 'monochrome',
    showEan: false,
    qrMap: {},
    printDate: '2026-12-29',
};

it('reuses exact HTML page boundaries, with A4 cut-sheet margins and empty positions', () => {
    const payload = generatePrintPayload(items, {
        ...options,
        skippedSlots: [0],
    })!;
    expect(payload.paper).toEqual({ widthMm: 210, heightMm: 297, marginMm: 8 });
    expect(payload.pageContents.length).toBeGreaterThan(1);
    expect(payload.pageContents.join('')).toBe(payload.bodyContentHtml);
    expect(payload.pageContents[0]).toContain('is-blank-slot');
    expect(paperPixels(payload.paper)).toEqual({ width: 794, height: 1123 });
});

it('uses zero-margin pre-cut sheets and the QR-only A4 margin', () => {
    expect(
        generatePrintPayload(items, {
            ...options,
            sheetTemplate: 'avery_l7163',
        })?.paper,
    ).toEqual({ widthMm: 210, heightMm: 297, marginMm: 0 });
    expect(
        generatePrintPayload(items, { ...options, variant: 'qr_only' })?.paper,
    ).toEqual({ widthMm: 210, heightMm: 297, marginMm: 6 });
});

it('preserves landscape thermal dimensions and one label per page', () => {
    const payload = generatePrintPayload(items.slice(0, 2), {
        ...options,
        size: 'thermal',
        thermalRollSize: '58x40',
    })!;
    expect(payload.paper).toEqual({ widthMm: 58, heightMm: 40, marginMm: 0 });
    expect(payload.pageContents).toHaveLength(2);
    expect(
        payload.pageContents.every((html) => html.includes('thermal-page')),
    ).toBe(true);
});

it('does not start a cancelled export', async () => {
    const controller = new AbortController();
    controller.abort();
    await expect(
        renderStickerPdf(
            generatePrintPayload(items, options)!,
            controller.signal,
        ),
    ).rejects.toMatchObject({ name: 'AbortError' });
});
