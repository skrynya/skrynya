<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { IMAGE_ACCEPT, normalizeUploadImages } from './imageUpload';

const props = defineProps<{
    id: string;
    choose: string;
    remove: string;
    invalid: string;
    limitMessage: string;
    maxFiles: number;
    disabled?: boolean;
    maxDimension?: number;
    maxBytes?: number;
}>();
const images = defineModel<string[]>({ required: true });
const emit = defineEmits<{ processing: [value: boolean] }>();
const busy = ref(false);
const error = ref('');
const remaining = computed(() =>
    Math.max(0, props.maxFiles - images.value.length),
);
let disposed = false;
async function chooseFiles(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';
    if (!files.length || busy.value || props.disabled) return;
    error.value = '';
    if (files.length > remaining.value) {
        error.value = props.limitMessage;
        return;
    }
    busy.value = true;
    emit('processing', true);
    try {
        const result = await normalizeUploadImages(
            files,
            props.maxDimension,
            props.maxBytes,
        );
        if (disposed) return;
        if (result.length > remaining.value) {
            error.value = props.limitMessage;
            return;
        }
        images.value = [...images.value, ...result];
    } catch {
        if (!disposed) error.value = props.invalid;
    } finally {
        busy.value = false;
        if (!disposed) emit('processing', false);
    }
}
function removeImage(index: number) {
    images.value = images.value.filter((_, current) => current !== index);
    error.value = '';
}
onBeforeUnmount(() => {
    disposed = true;
    if (busy.value) emit('processing', false);
});
</script>
<template>
    <div class="space-y-3 rounded-xl border border-border bg-card p-3">
        <label
            :for="id"
            class="flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-md border border-input bg-background px-3 text-sm font-medium focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
            :class="
                (disabled || busy || !remaining) &&
                'pointer-events-none opacity-50'
            "
        >
            <DynamicIcon
                :name="busy ? 'loader-2' : 'upload'"
                class="size-4 shrink-0"
                :class="busy && 'animate-spin'"
            />
            {{ choose }}
            <input
                :id="id"
                type="file"
                multiple
                :accept="IMAGE_ACCEPT"
                class="sr-only"
                :aria-label="choose"
                :disabled="disabled || busy || !remaining"
                @change="chooseFiles"
            />
        </label>
        <div v-if="images.length" class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <div
                v-for="(image, index) in images"
                :key="index"
                class="relative aspect-square overflow-hidden rounded-lg border border-border bg-muted/30"
            >
                <img
                    :src="image"
                    alt=""
                    class="absolute inset-0 size-full object-contain"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    class="absolute top-1 right-1 size-7 bg-card text-destructive"
                    :disabled="disabled || busy"
                    :aria-label="remove + ' ' + (index + 1)"
                    @click="removeImage(index)"
                    ><DynamicIcon name="trash-2" class="size-4"
                /></Button>
            </div>
        </div>
        <InputError v-if="error" :message="error" />
    </div>
</template>
