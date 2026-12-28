<script setup lang="ts">
import { computed, useTemplateRef } from 'vue';
import ChoiceOptionDraft from './ChoiceOptionDraft.vue';
import ChoiceOptionChip from './ChoiceOptionChip.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';
import type { ChoiceOption } from '@/types/form-schema';
import { useChoiceOptionEditor } from './useChoiceOptionEditor';

const props = defineProps<{
    id: string;
    label: string;
    iconCopy?: IconPickerCopy | null;
    error?: string;
    errors?: Record<string, string>;
    disabled?: boolean;
}>();
const rows = defineModel<ChoiceOption[]>({ required: true });
const {
    draft,
    editing,
    duplicate,
    invalidColor,
    canApply,
    reset,
    apply,
    beginEdit,
    update,
    remove,
} = useChoiceOptionEditor(rows, () => props.disabled);
const editor = useTemplateRef('editor');
const errorList = computed(() => [
    ...new Set(
        Object.entries(props.errors ?? {})
            .filter(([key]) => !key.includes('.translations.'))
            .map(([, message]) => message),
    ),
]);
function edit(index: number) {
    if (beginEdit(index)) editor.value?.focus();
}
function rowError(index: number): boolean {
    return Object.keys(props.errors ?? {}).some(
        (key) => key.startsWith(index + '.') && !key.includes('.translations.'),
    );
}
</script>

<template>
    <fieldset class="min-w-0 space-y-3" :disabled="disabled">
        <legend class="text-sm font-medium text-card-foreground">
            {{ label }}
        </legend>
        <div class="space-y-3 rounded-lg border border-border bg-muted/30 p-3">
            <ChoiceOptionDraft
                :id="id"
                ref="editor"
                v-model="draft"
                :icon-copy="iconCopy"
                :editing="editing !== null"
                :duplicate="duplicate"
                :invalid-color="invalidColor"
                :can-apply="canApply"
                :disabled="disabled"
                @apply="apply"
                @cancel="reset"
            />
            <p
                v-if="!rows.length"
                class="py-2 text-center text-xs text-muted-foreground"
            >
                {{ __('custom_attribute.no_choices') }}
            </p>
            <div v-else class="flex flex-wrap gap-2">
                <ChoiceOptionChip
                    v-for="(row, i) in rows"
                    :key="row.value + '-' + i"
                    :id="id + '-color-' + i"
                    :row="row"
                    :icon-copy="iconCopy"
                    :selected="editing === i"
                    :invalid="rowError(i)"
                    :edit-disabled="editing !== null"
                    :color-error="errors?.[i + '.color']"
                    :foreground-error="errors?.[i + '.foreground_color']"
                    :disabled="disabled"
                    @update="update(i, $event)"
                    @edit="edit(i)"
                    @remove="remove(i)"
                />
            </div>
            <p class="text-xs text-muted-foreground">
                {{ __('custom_attribute.options_hint') }}
            </p>
        </div>
        <InputError v-if="error" :message="error" />
        <InputError
            v-for="message in errorList"
            :key="message"
            :message="message"
        />
    </fieldset>
</template>
