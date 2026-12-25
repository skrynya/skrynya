<script setup lang="ts">
import { computed, toRef } from 'vue';
import InputError from '@/components/InputError.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import { Badge } from '@/components/ui/badge';
import ImageCropZoomControls from './ImageCropZoomControls.vue';
import { cropAspectLabel } from './imageCrop';
import type { CropSelection, ImageCropCopy } from './imageCrop';
import { useImageCrop } from './useImageCrop';

const props = defineProps<{
    source: ImageBitmap;
    aspectRatio: number;
    copy: ImageCropCopy;
    initial?: CropSelection;
    error?: string;
}>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ crop: [selection: CropSelection] }>();
const {
    selection,
    canvas,
    imagePreview,
    setZoom,
    reset,
    startDrag,
    moveDrag,
    stopDrag,
    keyboard,
} = useImageCrop({
    source: toRef(props, 'source'),
    aspectRatio: toRef(props, 'aspectRatio'),
    initial: toRef(props, 'initial'),
});
const aspectLabel = computed(() =>
    cropAspectLabel(props.aspectRatio, props.copy),
);
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="copy.title"
        :description="copy.description"
        icon="crop"
        :cancel-label="copy.cancel"
        :submit-label="copy.apply"
        action-icon="crop"
        wide
        @submit="emit('crop', { ...selection })"
    >
        <div class="flex min-w-0 flex-col items-center gap-3">
            <Badge variant="secondary">{{ aspectLabel }}</Badge>
            <canvas
                ref="canvas"
                tabindex="0"
                role="img"
                :aria-label="copy.viewport"
                class="block h-auto max-h-[42dvh] w-auto max-w-full cursor-grab touch-none rounded-xl border-2 border-dashed border-brand-tint/80 bg-muted outline-none select-none focus-visible:ring-2 focus-visible:ring-ring active:cursor-grabbing"
                :width="imagePreview.width"
                :height="imagePreview.height"
                @pointerdown="startDrag"
                @pointermove="moveDrag"
                @pointerup="stopDrag"
                @pointercancel="stopDrag"
                @lostpointercapture="stopDrag"
                @keydown="keyboard"
            />
        </div>
        <ImageCropZoomControls
            :copy="copy"
            :zoom="selection.zoom"
            @update:zoom="setZoom"
            @reset="reset"
        />
        <InputError v-if="error" :message="error" />
    </FormDialog>
</template>
