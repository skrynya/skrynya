<script setup lang="ts">
import { computed, onBeforeUnmount, ref, shallowRef } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import InputError from '@/components/InputError.vue';
import ImageCropDialog from '@/components/media/ImageCropDialog.vue';
import {
    BANNER_ASPECT_RATIO,
    cropRect,
    encodeCrop,
    initialCrop,
} from '@/components/media/imageCrop';
import type {
    CropSelection,
    ImageCropCopy,
} from '@/components/media/imageCrop';
import { __ } from '@/composables/useTranslation';

const props = withDefaults(
    defineProps<{
        id: string;
        choose: string;
        remove: string;
        invalid: string;
        hint: string;
        previewLabel: string;
        disabled?: boolean;
        maxDimension?: number;
        maxBytes?: number;
        wide?: boolean;
        currentPreview?: string | null;
        crop?: boolean;
        cropAspectRatio?: number;
        cropCopy?: ImageCropCopy;
    }>(),
    { crop: true },
);

const logo = defineModel<string>({ default: '' });
const emit = defineEmits<{ processing: [value: boolean] }>();
const pending = ref(false);
const error = ref(false);
const cropError = ref(false);
const cropOpen = ref(false);
const draft = shallowRef<ImageBitmap | null>(null);
const original = shallowRef<File | null>(null);
const draftFile = shallowRef<File | null>(null);
const lastSelection = ref<CropSelection>(initialCrop());
const dialogSelection = ref<CropSelection>(initialCrop());
let disposed = false;

const MAX_SOURCE_BYTES = 10 * 1024 * 1024;
const aspect = computed(() => {
    const configured = props.cropAspectRatio;
    return typeof configured === 'number' &&
        Number.isFinite(configured) &&
        configured >= 0.1 &&
        configured <= 10
        ? configured
        : props.wide
          ? BANNER_ASPECT_RATIO
          : 1;
});
const copy = computed<ImageCropCopy>(
    () =>
        props.cropCopy ?? {
            title: __('image_crop.title'),
            description: __('image_crop.description'),
            zoom: __('image_crop.zoom'),
            reset: __('image_crop.reset'),
            apply: __('image_crop.apply'),
            cancel: __('image_crop.cancel'),
            recrop: __('image_crop.recrop'),
            viewport: __('image_crop.viewport'),
            square: __('image_crop.square'),
            banner: __('image_crop.banner'),
        },
);
const preview = computed(() =>
    logo.value === 'keep' ? props.currentPreview : logo.value,
);

function processing(value: boolean) {
    pending.value = value;
    if (!disposed) emit('processing', value);
}

function closeDraft() {
    draft.value?.close();
    draft.value = null;
    draftFile.value = null;
    cropOpen.value = false;
    cropError.value = false;
    processing(false);
}

function removeImage() {
    original.value = null;
    logo.value = '';
    error.value = false;
}
function editCrop() {
    if (!original.value || pending.value || props.disabled) return;
    void prepareImage(original.value, lastSelection.value);
}

function applyCrop(selection: CropSelection) {
    const source = draft.value;
    if (!source) return;
    try {
        const result = encodeCrop(
            source,
            cropRect(source, aspect.value, selection),
            props.maxDimension ?? 512,
            props.maxBytes ?? 128 * 1024,
        );
        original.value = draftFile.value;
        lastSelection.value = { ...selection };
        logo.value = result;
        closeDraft();
    } catch {
        cropError.value = true;
    }
}

function chooseFile(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || props.disabled || pending.value) return;
    void prepareImage(file, initialCrop());
}

async function prepareImage(file: File, selection: CropSelection) {
    error.value = false;
    processing(true);
    let bitmap: ImageBitmap | null = null;
    try {
        if (
            !['image/png', 'image/jpeg', 'image/webp'].includes(file.type) ||
            file.size > MAX_SOURCE_BYTES
        )
            throw new Error();
        bitmap = await createImageBitmap(file);
        if (disposed) return;
        if (
            !bitmap.width ||
            !bitmap.height ||
            bitmap.width * bitmap.height > 40_000_000
        )
            throw new Error();
        if (props.crop) {
            draft.value = bitmap;
            draftFile.value = file;
            bitmap = null;
            dialogSelection.value = { ...selection };
            cropError.value = false;
            cropOpen.value = true;
            return;
        }
        logo.value = encodeCrop(
            bitmap,
            { x: 0, y: 0, width: bitmap.width, height: bitmap.height },
            props.maxDimension ?? 512,
            props.maxBytes ?? 128 * 1024,
            true,
        );
    } catch {
        if (!disposed) error.value = true;
    } finally {
        bitmap?.close();
        if (!cropOpen.value && !disposed) processing(false);
    }
}

onBeforeUnmount(() => {
    disposed = true;
    draft.value?.close();
    if (pending.value) emit('processing', false);
});
</script>

<template>
    <div
        class="grid min-w-0 items-center gap-3 rounded-xl border border-border bg-card p-3"
        :class="wide ? 'grid-cols-1' : 'grid-cols-[auto_minmax(0,1fr)]'"
    >
        <div
            class="flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted"
            :class="[wide ? 'w-full' : 'size-16', !preview && 'border-dashed']"
            :style="wide ? { aspectRatio: String(aspect) } : undefined"
        >
            <img
                v-if="preview"
                :src="preview"
                :alt="previewLabel"
                class="size-full"
                :class="wide ? 'object-cover' : 'object-contain'"
            />
            <DynamicIcon
                v-else
                name="image"
                class="size-6 text-muted-foreground"
            />
        </div>
        <div class="@container flex min-w-0 items-center gap-2">
            <label
                :for="id"
                :title="choose"
                class="flex h-9 min-w-0 flex-1 cursor-pointer items-center justify-center gap-2 rounded-md border border-input bg-background px-2.5 text-sm font-medium focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
                :class="
                    (disabled || pending) && 'pointer-events-none opacity-50'
                "
            >
                <DynamicIcon
                    :name="pending ? 'loader-2' : 'upload'"
                    class="size-4 shrink-0"
                    :class="{ 'animate-spin': pending }"
                />
                <span class="min-w-0 truncate @min-[16rem]:hidden">{{
                    __('common_ui.choose')
                }}</span>
                <span class="hidden min-w-0 truncate @min-[16rem]:block">{{
                    choose
                }}</span>
                <input
                    :id="id"
                    type="file"
                    :aria-label="choose"
                    accept="image/png,image/jpeg,image/webp"
                    class="sr-only"
                    :disabled="disabled || pending"
                    @change="chooseFile"
                />
            </label>
            <Button
                v-if="original && crop && logo"
                type="button"
                variant="outline"
                size="icon"
                :title="copy.recrop"
                :aria-label="copy.recrop"
                :disabled="disabled || pending"
                @click="editCrop"
            >
                <DynamicIcon name="crop" class="size-4" />
            </Button>
            <Button
                v-if="logo"
                type="button"
                variant="ghost-destructive"
                size="icon"
                :title="props.remove"
                :aria-label="props.remove"
                :disabled="disabled || pending"
                @click="removeImage"
            >
                <DynamicIcon name="trash-2" class="size-4" />
            </Button>
        </div>
        <p v-if="hint" class="col-span-full text-xs text-muted-foreground">
            {{ hint }}
        </p>
        <InputError v-if="error" class="col-span-full" :message="invalid" />
    </div>
    <ImageCropDialog
        v-if="cropOpen && draft"
        :open="cropOpen"
        :source="draft"
        :aspect-ratio="aspect"
        :copy="copy"
        :initial="dialogSelection"
        :error="cropError ? invalid : undefined"
        @update:open="
            (value) => {
                if (!value) closeDraft();
            }
        "
        @crop="applyCrop"
    />
</template>
