import { ref, watch, type Ref } from 'vue';
import type { StickerIdentity } from '@/types/stickers';
import { prepareStickerRecords } from './stickerPreparationClient';

export type EntityQrContext = {
    organizationId: number;
    record: StickerIdentity;
};

export function useEntityQrPreview(
    context: EntityQrContext,
    open: Ref<boolean>,
) {
    const includeLogo = ref(true);
    const revision = ref(0);
    const busy = ref(false);
    const failed = ref(false);
    const result = ref<{
        title: string;
        url: string;
        svg: string;
        dataUri: string;
    } | null>(null);

    watch(
        () =>
            [
                open.value,
                context.organizationId,
                context.record.type,
                context.record.id,
                includeLogo.value,
                revision.value,
            ] as const,
        async ([visible, organization, type, id, logo], _, onCleanup) => {
            const controller = new AbortController();
            onCleanup(() => controller.abort());
            result.value = null;
            failed.value = false;
            busy.value = visible;
            if (!visible) return;
            try {
                const { data, qr } = await prepareStickerRecords(
                    organization,
                    [{ type, id }],
                    logo,
                    controller.signal,
                );
                const entity = data.find(
                    (row) => row.type === type && Number(row.id) === id,
                );
                const code = entity && qr[entity.url];
                if (
                    !entity ||
                    !code ||
                    !code.dataUri.startsWith('data:image/png;base64,')
                )
                    throw new Error('QR unavailable');
                if (!controller.signal.aborted)
                    result.value = {
                        title: entity.title,
                        url: entity.url,
                        ...code,
                    };
            } catch {
                if (!controller.signal.aborted) failed.value = true;
            } finally {
                if (!controller.signal.aborted) busy.value = false;
            }
        },
    );
    function downloadSvg() {
        if (!result.value) return;
        const url = URL.createObjectURL(
            new Blob([result.value.svg], { type: 'image/svg+xml' }),
        );
        const link = document.createElement('a');
        link.href = url;
        link.download = 'qr-code.svg';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function retry() {
        revision.value++;
    }

    return { includeLogo, busy, failed, result, retry, downloadSvg };
}
