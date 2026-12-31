<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { PrintPayload } from './engine/printPayload';
import type { PrintableEntity, QrMap } from './engine/types';
import type { PrintSettings } from './stickerSettings';
import { printStickers, usePrintRevisionGuard } from './engine/printActions';
import { downloadZplFile } from './engine/zplGenerator';
import type { StickerPagePlan } from './engine/printLayout';
import { useStickerPdf } from './useStickerPdf';
const props = defineProps<{
    payload: PrintPayload | null;
    plan: StickerPagePlan;
    items: PrintableEntity[];
    settings: PrintSettings;
    qr: QrMap;
    loading: boolean;
    failed: boolean;
    tooMany: boolean;
    invalidBarcode: boolean;
}>();
const emit = defineEmits<{ refresh: [] }>();
const {
    busy: pdfBusy,
    failed: pdfFailed,
    completed: pdfCompleted,
    download: downloadPdf,
    cancel: cancelPdf,
} = useStickerPdf(() => props.payload);
const guard = usePrintRevisionGuard(() => props.payload?.fullHtmlDoc);
const singleQr = computed(() =>
    Object.values(props.qr).length === 1 ? Object.values(props.qr)[0] : null,
);
function print() {
    if (props.payload)
        printStickers(props.payload, guard.capture(props.payload.fullHtmlDoc));
}
function download(text: string, mime: string, name: string) {
    const url = URL.createObjectURL(new Blob([text], { type: mime }));
    const a = document.createElement('a');
    a.href = url;
    a.download = name;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
function zpl() {
    if (
        props.items.length &&
        props.settings.printer_type === 'thermal' &&
        !props.invalidBarcode
    )
        downloadZplFile(props.items, {
            dpi: props.settings.dpi,
            rollSize: props.settings.thermal_roll_size,
            variant: props.settings.variant,
            barcodeType: props.settings.barcode_type,
        });
}
</script>
<template>
    <section class="space-y-3 rounded-xl border bg-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">{{ __('stickers.preview') }}</h2>
            <span class="text-sm text-muted-foreground"
                >{{ __('stickers.labels') }}: {{ plan.stats.totalStickers }} ·
                {{ __('stickers.pages') }}: {{ plan.stats.totalPages }}</span
            >
        </div>
        <p v-if="tooMany" class="text-sm text-warning-text">
            {{ __('stickers.limit') }}
        </p>
        <p v-else-if="invalidBarcode" class="text-sm text-warning-text">
            {{ __('stickers.barcode_invalid') }}
        </p>
        <p
            v-else-if="failed"
            class="flex flex-wrap gap-2 text-sm text-error-text"
        >
            {{ __('stickers.prepare_error') }}
            <Button size="sm" variant="outline" @click="emit('refresh')">{{
                __('stickers.refresh')
            }}</Button>
        </p>
        <p v-else-if="loading" class="p-4 text-sm text-muted-foreground">
            {{ __('common_ui.loading') }}
        </p>
        <iframe
            v-else-if="payload"
            :title="__('stickers.preview')"
            :srcdoc="payload.fullHtmlDoc"
            sandbox="allow-same-origin allow-modals"
            class="h-[min(72vh,48rem)] w-full rounded-lg border bg-white"
        />
        <p
            v-else
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            {{ __('stickers.no_selection') }}
        </p>
        <div class="flex flex-wrap gap-2">
            <Button :disabled="!payload || loading" @click="print"
                ><DynamicIcon name="printer" />{{
                    __('stickers.print')
                }}</Button
            >
            <Button
                variant="outline"
                :disabled="!payload || loading"
                @click="
                    payload &&
                    download(
                        payload.fullHtmlDoc,
                        'text/html;charset=utf-8',
                        'stickers.html',
                    )
                "
                ><DynamicIcon name="download" />{{
                    __('stickers.download_html')
                }}</Button
            >
            <Button
                variant="outline"
                :disabled="!payload || loading || pdfBusy"
                @click="downloadPdf"
                ><DynamicIcon
                    :name="pdfBusy ? 'loader-2' : 'file-down'"
                    :class="{ 'animate-spin': pdfBusy }"
                />{{ __('stickers.download_pdf') }}</Button
            >
            <Button v-if="pdfBusy" variant="ghost" @click="cancelPdf">{{
                __('access.cancel')
            }}</Button>
            <Button
                v-if="settings.printer_type === 'thermal'"
                variant="outline"
                :disabled="!payload || loading"
                @click="zpl"
                ><DynamicIcon name="file-code" />{{
                    __('stickers.download_zpl')
                }}</Button
            >
            <Button
                v-if="singleQr"
                variant="outline"
                @click="download(singleQr.svg, 'image/svg+xml', 'qr-code.svg')"
                ><DynamicIcon name="qr-code" />{{
                    __('stickers.download_qr')
                }}
                SVG</Button
            >
            <a
                v-if="singleQr"
                class="inline-flex items-center gap-1 rounded-lg border px-3 py-2 text-sm hover:bg-muted"
                :href="singleQr.dataUri"
                download="qr-code.png"
                ><DynamicIcon name="download" class="size-4" />PNG</a
            >
        </div>
        <p v-if="pdfBusy" role="status" class="text-sm text-muted-foreground">
            {{ __('stickers.generating_pdf') }} {{ pdfCompleted }}/{{
                plan.stats.totalPages
            }}
        </p>
        <p v-if="pdfFailed" role="alert" class="text-sm text-error-text">
            {{ __('stickers.pdf_error') }}
        </p>
        <p class="text-xs text-muted-foreground">
            {{ __('stickers.actual_size') }}
        </p>
    </section>
</template>
