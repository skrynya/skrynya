import { afterEach, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { prepareStickerRecords } from '@/components/stickers/stickerPreparationClient';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

afterEach(() => vi.unstubAllGlobals());

it('renders a separate accessible QR button without touching the print queue', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(EntityQrButton, {
                    organizationId: 1,
                    record: { type: 'serial_number', id: 2 },
                    compact: true,
                }),
        }),
    );
    expect(html).toContain('aria-label="stickers.qr"');
    expect(html).not.toContain('stickers.add_queue');
});

it('requests only the chosen organization and record with the logo choice and CSRF header', async () => {
    const response = {
        data: [
            {
                id: 2,
                type: 'serial_number',
                title: 'Camera',
                url: 'https://example.test/serial',
            },
        ],
        qr: {},
    };
    const fetcher = vi.fn(
        async () => new Response(JSON.stringify(response), { status: 200 }),
    );
    vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=token%2Fvalue' });
    vi.stubGlobal('fetch', fetcher);
    const signal = new AbortController().signal;
    expect(
        await prepareStickerRecords(
            1,
            [{ type: 'serial_number', id: 2 }],
            false,
            signal,
        ),
    ).toEqual(response);
    expect(fetcher).toHaveBeenCalledWith(
        '/stickers/1/prepare',
        expect.objectContaining({
            method: 'POST',
            headers: expect.objectContaining({ 'X-XSRF-TOKEN': 'token/value' }),
            body: JSON.stringify({
                records: [{ type: 'serial_number', id: 2 }],
                include_logo: false,
            }),
            signal,
        }),
    );
});
