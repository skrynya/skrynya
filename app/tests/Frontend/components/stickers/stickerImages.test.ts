import { afterEach, expect, it, vi } from 'vite-plus/test';
import { embedStickerImages } from '@/components/stickers/stickerImages';
import { generatePrintPayload } from '@/components/stickers/engine/printPayload';
import type { PrintableEntity } from '@/components/stickers/engine/types';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    trans_choice: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

afterEach(() => vi.unstubAllGlobals());

it('embeds same-origin photos once, including nested content, and removes unavailable photos', async () => {
    const fetcher = vi.fn(async (url: string) =>
        url.endsWith('/ok')
            ? new Response(new Uint8Array([1, 2, 3]), {
                  headers: { 'Content-Type': 'image/webp' },
              })
            : new Response('not found', { status: 404 }),
    );
    vi.stubGlobal('fetch', fetcher);
    const rows: PrintableEntity[] = [
        {
            id: 1,
            type: 'container',
            title: 'Box',
            code: 'BOX',
            url: 'https://app.test/box',
            image: '/ok',
            entity: {
                id: 1,
                items: [
                    { name: 'Tool', image: '/ok', quantity: 1 },
                    { name: 'Missing', image: '/missing' },
                    { name: 'External', image: '//other.test/image' },
                ],
                children: [{ image: '/ok', items: [{ image: '/ok' }] }],
            },
        },
    ];
    const result = await embedStickerImages(
        rows,
        'https://app.test',
        new AbortController().signal,
    );
    const uri = 'data:image/webp;base64,AQID';
    expect(result[0].image).toBe(uri);
    expect(
        result[0].entity.items.map(
            (item: { image: string | null }) => item.image,
        ),
    ).toEqual([uri, null, null]);
    expect(result[0].entity.children[0].items[0].image).toBe(uri);
    expect(rows[0].entity.items[0].image).toBe('/ok');
    const html =
        generatePrintPayload(result, {
            variant: 'full',
            size: 'large',
            qrCount: '24',
            colorSchema: 'monochrome',
            showEan: false,
            showImage: true,
            imagePrintTarget: 'both',
            qrMap: {},
            printDate: '2026-12-29',
        })?.fullHtmlDoc ?? '';
    expect(html).toContain(`src="${uri}"`);
    expect(html).toContain('Missing');
    expect(html).not.toContain('src="/missing"');
    expect(html).not.toContain('other.test');
    expect(fetcher).toHaveBeenCalledTimes(2);
    expect(fetcher).toHaveBeenCalledWith(
        'https://app.test/ok',
        expect.objectContaining({
            credentials: 'same-origin',
            redirect: 'error',
        }),
    );
});
