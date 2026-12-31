<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import StickerPaletteEditor from '@/components/stickers/StickerPaletteEditor.vue';
import {
    paletteValue,
    validStickerPalette,
    type StickerPalette,
} from '@/components/stickers/stickerPalette';
import type { PrintTemplate } from '@/components/stickers/engine/types';
import { update } from '@/routes/print-templates/palette';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    organizationId: number;
    template: PrintTemplate;
    palette: StickerPalette;
}>();
const open = defineModel<boolean>('open', { required: true });
const form = useForm({
    accent_colors: paletteValue(props.template.options?.accent_colors),
});
watch(
    [open, () => props.template.id],
    ([visible]) => {
        if (!visible) return;
        form.defaults(
            'accent_colors',
            paletteValue(props.template.options?.accent_colors),
        );
        form.reset('accent_colors');
        form.clearErrors();
    },
    { immediate: true },
);
const valid = computed(() => validStickerPalette(form.accent_colors));
const errors = computed(() =>
    Object.fromEntries(
        Object.entries(form.errors)
            .filter(([key]) => key.startsWith('accent_colors.'))
            .map(([key, message]) => [key.slice(14), message]),
    ),
);
function submit() {
    if (!valid.value || !form.isDirty || form.processing) return;
    form.patch(
        update.url({
            organization: props.organizationId,
            template: Number(props.template.id),
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        },
    );
}
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="__('stickers.palette_template')"
        :description="
            template.name + ' · ' + __('stickers.palette_template_description')
        "
        icon="palette"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :submit-disabled="!valid || !form.isDirty"
        :busy="form.processing"
        wide
        @submit="submit"
    >
        <StickerPaletteEditor
            id="print-template-palette"
            v-model="form.accent_colors"
            :fallback="palette"
            inherit
            :disabled="form.processing"
            :errors="errors"
        />
    </FormDialog>
</template>
