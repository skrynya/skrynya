<script setup lang="ts">
import { ref } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import InputError from '@/components/InputError.vue';

const props = defineProps<{
    id: string;
    choose: string;
    remove: string;
    invalid: string;
    hint: string;
    previewLabel: string;
    disabled?: boolean;
}>();
const logo = defineModel<string>({ default: '' });
const emit = defineEmits<{ processing: [value: boolean] }>();
const pending = ref(false);
const error = ref(false);
const MAX_SOURCE_BYTES = 10 * 1024 * 1024;
const MAX_LOGO_BYTES = 128 * 1024;

async function chooseFile(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || props.disabled || pending.value) return;
    error.value = false;
    pending.value = true;
    emit('processing', true);
    let bitmap: ImageBitmap | undefined;
    try {
        if (
            !['image/png', 'image/jpeg', 'image/webp'].includes(file.type) ||
            file.size > MAX_SOURCE_BYTES
        )
            throw new Error();
        bitmap = await createImageBitmap(file);
        if (
            !bitmap.width ||
            !bitmap.height ||
            bitmap.width * bitmap.height > 40_000_000
        )
            throw new Error();
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        if (!context) throw new Error();
        for (const limit of [512, 384, 256, 128]) {
            const ratio = Math.min(
                1,
                limit / Math.max(bitmap.width, bitmap.height),
            );
            canvas.width = Math.max(1, Math.round(bitmap.width * ratio));
            canvas.height = Math.max(1, Math.round(bitmap.height * ratio));
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const result = canvas.toDataURL('image/webp', 0.86);
            const encoded = result.split(',')[1] ?? '';
            if (encoded.length > 0 && encoded.length * 0.75 <= MAX_LOGO_BYTES) {
                logo.value = result;
                return;
            }
        }
        throw new Error();
    } catch {
        error.value = true;
    } finally {
        bitmap?.close();
        pending.value = false;
        emit('processing', false);
    }
}
</script>

<template>
    <div class="flex items-start gap-3 rounded-lg border border-border p-3">
        <div
            class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted"
        >
            <img
                v-if="logo"
                :src="logo"
                :alt="previewLabel"
                class="size-full object-contain"
            />
            <DynamicIcon
                v-else
                name="image"
                class="size-6 text-muted-foreground"
            />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <label
                    :for="id"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
                    :class="
                        (disabled || pending) &&
                        'pointer-events-none opacity-50'
                    "
                >
                    <DynamicIcon
                        :name="pending ? 'loader-2' : 'upload'"
                        :class="pending ? 'size-4 animate-spin' : 'size-4'"
                    />
                    {{ choose }}
                    <input
                        :id="id"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="sr-only"
                        :disabled="disabled || pending"
                        @change="chooseFile"
                    />
                </label>
                <Button
                    v-if="logo"
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="disabled || pending"
                    @click="
                        logo = '';
                        error = false;
                    "
                >
                    <DynamicIcon name="x" class="size-4" />{{ remove }}
                </Button>
            </div>
            <p class="text-xs text-muted-foreground">{{ hint }}</p>
            <InputError v-if="error" :message="invalid" />
        </div>
    </div>
</template>
