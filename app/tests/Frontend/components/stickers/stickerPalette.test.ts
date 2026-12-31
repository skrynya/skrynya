import { expect, it, vi } from 'vite-plus/test';
import {
    paletteValue,
    resolveStickerPalette,
    validStickerPalette,
} from '@/components/stickers/stickerPalette';
import { getModelTheme } from '@/components/stickers/engine/stickerTheme';
import { generatePrintPayload } from '@/components/stickers/engine/printPayload';
import type { PrintOptions } from '@/components/stickers/engine/printLayout';
import type { PrintableEntity } from '@/components/stickers/engine/types';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    trans_choice: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

it('inherits a separate color per entity and ignores null or invalid overrides', () => {
    const palette = resolveStickerPalette(
        { item: '#224466', room: '#123456' },
        { item: '#339955', container: '#663399' },
        paletteValue({ item: '#112233', room: null }),
    );
    expect(palette.item).toBe('#112233');
    expect(palette.room).toBe('#123456');
    expect(palette.container).toBe('#663399');
    expect(palette.floor).toBe('#4f46e5');
    expect(resolveStickerPalette({ item: 'malicious;display:none' }).item).toBe(
        '#059669',
    );
    expect(validStickerPalette({ ...paletteValue(), item: '#12' })).toBe(false);
    expect(getModelTheme('item', true, palette).primaryColor).toBe('#112233');
    expect(getModelTheme('item', true, { item: '#fefefe' }).badgeText).toBe(
        '#000000',
    );
    expect(getModelTheme('item', false, palette).primaryColor).toBe('#111827');
});

it('applies the same palette to the printable document, including content icons, and ignores it in monochrome', () => {
    const item: PrintableEntity = {
        id: 1,
        type: 'container',
        title: 'Box',
        code: 'BOX',
        url: 'https://example.test/box',
        entity: {
            items: [
                { id: 1, name: 'Cable', quantity: 1 },
                {
                    id: 2,
                    name: 'Serial item',
                    quantity: 1,
                    serial_number: 'S1',
                },
            ],
        },
    };
    const palette = resolveStickerPalette({
        container: '#123456',
        item: '#234567',
        serial_number: '#345678',
    });
    const options: PrintOptions = {
        variant: 'full',
        size: 'large',
        qrCount: '24',
        colorSchema: 'type_colored',
        showEan: false,
        accentColors: palette,
        qrMap: {},
        printDate: '2026-12-29',
    };
    const colored =
        generatePrintPayload([item], options)?.bodyContentHtml ?? '';
    expect(colored).toContain('border: 1.5px solid #123456');
    expect(colored).toContain('stroke="#234567"');
    expect(colored).toContain('background-color: #345678');
    const mono =
        generatePrintPayload([item], { ...options, colorSchema: 'monochrome' })
            ?.bodyContentHtml ?? '';
    expect(mono).not.toContain('#123456');
    expect(mono).not.toContain('#234567');
    expect(mono).not.toContain('#345678');
    expect(mono).toContain('stroke="#111827"');
});
