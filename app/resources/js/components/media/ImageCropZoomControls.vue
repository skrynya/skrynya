<script setup lang="ts">
import { useId } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { MAX_CROP_ZOOM } from './imageCrop';
import type { ImageCropCopy } from './imageCrop';

const props = defineProps<{
    zoom: number;
    copy: Pick<ImageCropCopy, 'zoom' | 'reset'>;
}>();
const emit = defineEmits<{ 'update:zoom': [value: number]; reset: [] }>();
const zoomId = useId();
const ZOOM_INCREMENT = 0.2;

function changeZoom(delta: number) {
    emit('update:zoom', props.zoom + delta);
}

function updateRange(event: Event) {
    emit('update:zoom', Number((event.target as HTMLInputElement).value));
}
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-2">
            <label class="text-sm font-medium" :for="zoomId">{{
                copy.zoom
            }}</label>
            <span class="text-xs text-muted-foreground tabular-nums"
                >{{ Math.round(zoom * 100) }}%</span
            >
        </div>
        <div class="flex min-w-0 items-center gap-2">
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :aria-label="copy.zoom + ' −'"
                :disabled="zoom <= 1"
                @click="changeZoom(-ZOOM_INCREMENT)"
            >
                <DynamicIcon name="minus" />
            </Button>
            <input
                :id="zoomId"
                :value="zoom"
                type="range"
                min="1"
                :max="MAX_CROP_ZOOM"
                step="0.05"
                class="min-w-0 flex-1 accent-primary"
                @input="updateRange"
            />
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :aria-label="copy.zoom + ' +'"
                :disabled="zoom >= MAX_CROP_ZOOM"
                @click="changeZoom(ZOOM_INCREMENT)"
            >
                <DynamicIcon name="plus" />
            </Button>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                @click="emit('reset')"
            >
                <DynamicIcon name="rotate-ccw" />{{ copy.reset }}
            </Button>
        </div>
    </div>
</template>
