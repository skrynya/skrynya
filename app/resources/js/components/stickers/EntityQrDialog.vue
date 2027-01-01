<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter } from '@/components/ui/dialog';
import DialogHeading from '@/components/ui/dialog/DialogHeading.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import { useEntityQrPreview, type EntityQrContext } from './useEntityQrPreview';

const props = defineProps<EntityQrContext>();
const open = defineModel<boolean>('open', { required: true });
const { includeLogo, busy, failed, result, retry, downloadSvg } =
    useEntityQrPreview(props, open);
</script>
<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="open" class="max-w-[calc(100vw-2rem)] sm:max-w-md">
            <DialogHeading
                icon="qr-code"
                :title="__('stickers.qr')"
                :description="
                    result?.title ?? __('stickers.qr_scan_instruction')
                "
            />
            <div class="flex flex-col items-center gap-4">
                <div
                    v-if="busy"
                    role="status"
                    class="flex min-h-48 items-center justify-center"
                >
                    <DynamicIcon
                        name="loader-circle"
                        class="size-8 animate-spin text-muted-foreground"
                    />
                </div>
                <div
                    v-else-if="failed"
                    role="alert"
                    class="flex flex-col items-center gap-3 py-8 text-sm text-error-text"
                >
                    {{ __('stickers.prepare_error') }}
                    <Button type="button" variant="outline" @click="retry">{{
                        __('stickers.qr_retry')
                    }}</Button>
                </div>
                <template v-else-if="result">
                    <img
                        :src="result.dataUri"
                        alt="QR code"
                        class="aspect-square w-full max-w-72 rounded-lg bg-white p-2"
                    />
                    <a
                        :href="result.url"
                        class="text-center text-sm break-all text-brand hover:underline"
                        >{{ result.url }}</a
                    >
                </template>
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="includeLogo"
                        type="checkbox"
                        class="size-4 accent-brand"
                    />{{ __('stickers.include_logo') }}</label
                >
            </div>
            <DialogFooter>
                <Button variant="outline" type="button" @click="open = false">{{
                    __('access.cancel')
                }}</Button>
                <Button
                    v-if="result"
                    variant="outline"
                    type="button"
                    @click="downloadSvg"
                    ><DynamicIcon name="download" />SVG</Button
                >
                <Button v-if="result" as-child
                    ><a :href="result.dataUri" download="qr-code.png"
                        ><DynamicIcon name="download" />PNG</a
                    ></Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
