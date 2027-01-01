import { afterEach, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import { useEntityQrPreview } from '@/components/stickers/useEntityQrPreview';
import type { StickerIdentity } from '@/types/stickers';

function response(id: number) {
    const url = 'https://app.test/serial/' + id;
    return new Response(
        JSON.stringify({
            data: [{ id, type: 'serial_number', title: 'Serial ' + id, url }],
            qr: {
                [url]: { svg: '<svg/>', dataUri: 'data:image/png;base64,AA==' },
            },
        }),
        { status: 200 },
    );
}

afterEach(() => vi.unstubAllGlobals());

it('loads lazily, discards an outdated request and clears the preview on close', async () => {
    vi.stubGlobal('document', { cookie: '' });
    const pending: {
        signal: AbortSignal;
        resolve: (value: Response) => void;
    }[] = [];
    const fetcher = vi.fn(
        (_url: string, options: RequestInit) =>
            new Promise<Response>((resolve) =>
                pending.push({
                    signal: options.signal as AbortSignal,
                    resolve,
                }),
            ),
    );
    vi.stubGlobal('fetch', fetcher);
    const scope = effectScope();
    const open = ref(false);
    const context = reactive({
        organizationId: 1,
        record: { type: 'serial_number', id: 2 } as StickerIdentity,
    });
    const preview = scope.run(() => useEntityQrPreview(context, open))!;
    try {
        expect(fetcher).not.toHaveBeenCalled();
        open.value = true;
        await nextTick();
        expect(preview.busy.value).toBe(true);
        context.record.id = 3;
        await nextTick();
        expect(pending[0].signal.aborted).toBe(true);
        pending[1].resolve(response(3));
        await vi.waitFor(() =>
            expect(preview.result.value?.title).toBe('Serial 3'),
        );
        pending[0].resolve(response(2));
        await new Promise((resolve) => setTimeout(resolve, 0));
        expect(preview.result.value?.title).toBe('Serial 3');
        open.value = false;
        await nextTick();
        expect(preview.result.value).toBeNull();
        expect(preview.busy.value).toBe(false);
    } finally {
        scope.stop();
    }
});

it('can retry a failed QR request and regenerate it without a logo', async () => {
    vi.stubGlobal('document', { cookie: '' });
    const fetcher = vi
        .fn()
        .mockResolvedValueOnce(new Response('unavailable', { status: 503 }))
        .mockImplementation(async () => response(2));
    vi.stubGlobal('fetch', fetcher);
    const scope = effectScope();
    const open = ref(false);
    const state = scope.run(() =>
        useEntityQrPreview(
            { organizationId: 1, record: { type: 'serial_number', id: 2 } },
            open,
        ),
    )!;
    try {
        open.value = true;
        await vi.waitFor(() => expect(state.failed.value).toBe(true));
        state.retry();
        await vi.waitFor(() =>
            expect(state.result.value?.title).toBe('Serial 2'),
        );
        expect(state.failed.value).toBe(false);
        state.includeLogo.value = false;
        await vi.waitFor(() => expect(fetcher).toHaveBeenCalledTimes(3));
        expect(fetcher.mock.calls[2][1].body).toBe(
            JSON.stringify({
                records: [{ type: 'serial_number', id: 2 }],
                include_logo: false,
            }),
        );
    } finally {
        scope.stop();
    }
});
