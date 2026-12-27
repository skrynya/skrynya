<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { __ } from '@/composables/useTranslation';
const props = defineProps<{
    images: { key: string; url: string }[];
    title: string;
}>();
const selected = defineModel<string | null>({ required: true });
const index = computed(() =>
    props.images.findIndex((image) => image.key === selected.value),
);
const image = computed(() => props.images[index.value]);
const open = computed({
    get: () => !!image.value,
    set: (value) => {
        if (!value) selected.value = null;
    },
});
function step(offset: number) {
    if (index.value < 0 || !props.images.length) return;
    selected.value =
        props.images[
            (index.value + offset + props.images.length) % props.images.length
        ]?.key ?? null;
}
</script>
<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex max-w-[calc(100%-1rem)] flex-col gap-3 overflow-hidden p-4 sm:max-w-[min(90vw,64rem)] sm:p-5"
            @keydown.left.prevent="step(-1)"
            @keydown.right.prevent="step(1)"
        >
            <div class="pr-16">
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="image" aria-live="polite"
                    >{{ index + 1 }} / {{ images.length }}</DialogDescription
                >
            </div>
            <div
                v-if="image"
                class="flex h-[65dvh] max-h-[40rem] min-h-0 shrink items-center justify-center overflow-hidden rounded-lg bg-muted/40"
            >
                <img
                    :key="image.key"
                    :src="image.url"
                    :alt="title"
                    class="size-full object-contain"
                />
            </div>
            <div
                v-if="images.length > 1"
                class="flex items-center justify-between gap-3"
            >
                <Button type="button" variant="outline" @click="step(-1)"
                    ><DynamicIcon name="chevron-left" />{{
                        __('item.previous_photo')
                    }}</Button
                >
                <Button type="button" variant="outline" @click="step(1)"
                    >{{ __('item.next_photo')
                    }}<DynamicIcon name="chevron-right"
                /></Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
