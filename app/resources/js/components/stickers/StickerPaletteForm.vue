<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import StickerPaletteEditor from './StickerPaletteEditor.vue';
import {
    paletteValue,
    validStickerPalette,
    type StickerPaletteEditorData,
} from './stickerPalette';

const props = defineProps<{
    id: string;
    palette: StickerPaletteEditorData;
    url: string;
    canEdit: boolean;
    scope: 'global' | 'organization';
    embedded?: boolean;
}>();
const form = useForm({ accent_colors: paletteValue(props.palette.overrides) });
watch(
    () => props.palette.overrides,
    (value) => {
        form.defaults('accent_colors', paletteValue(value));
        form.reset('accent_colors');
    },
);
const errors = computed(() =>
    Object.fromEntries(
        Object.entries(form.errors)
            .filter(([key]) => key.startsWith('accent_colors.'))
            .map(([key, message]) => [key.slice(14), message]),
    ),
);
const valid = computed(() => validStickerPalette(form.accent_colors));
</script>
<template>
    <section class="space-y-4">
        <Heading
            v-if="!embedded"
            variant="small"
            :title="__('stickers.palette_' + scope)"
            :description="__('stickers.palette_' + scope + '_description')"
        />
        <form
            class="space-y-3"
            @submit.prevent="valid && form.patch(url, { preserveScroll: true })"
        >
            <StickerPaletteEditor
                :id="id"
                v-model="form.accent_colors"
                :fallback="palette.fallback"
                :inherit="scope === 'organization'"
                :disabled="form.processing || !canEdit"
                :errors="errors"
            />
            <Button
                v-if="canEdit"
                type="submit"
                :disabled="form.processing || !valid || !form.isDirty"
                >{{ __('access.save') }}</Button
            >
        </form>
    </section>
</template>
