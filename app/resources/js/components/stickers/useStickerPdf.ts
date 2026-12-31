import { onScopeDispose, ref, watch } from 'vue';
import type { PrintPayload } from './engine/printPayload';
import { renderStickerPdf } from './engine/stickerPdf';

export function useStickerPdf(payload: () => PrintPayload | null) {
    const busy = ref(false),
        failed = ref(false),
        completed = ref(0);
    let controller: AbortController | null = null;
    const cancel = () => {
        controller?.abort();
        failed.value = false;
    };
    watch(payload, cancel);
    onScopeDispose(cancel);
    async function download() {
        const current = payload();
        if (!current || busy.value) return;
        const request = new AbortController();
        controller = request;
        busy.value = true;
        failed.value = false;
        completed.value = 0;
        try {
            const blob = await renderStickerPdf(
                current,
                request.signal,
                (count) => {
                    completed.value = count;
                },
            );
            if (request.signal.aborted || payload() !== current) return;
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'stickers.pdf';
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch {
            if (!request.signal.aborted) failed.value = true;
        } finally {
            if (controller === request) {
                controller = null;
                busy.value = false;
            }
        }
    }
    return { busy, failed, completed, download, cancel };
}
