<script setup lang="ts">
import { computed } from 'vue';
import SchemaFieldRenderer from './SchemaFieldRenderer.vue';
import TranslatedFormTabs from './TranslatedFormTabs.vue';
import ChoiceOptionTranslationFields from './ChoiceOptionTranslationFields.vue';
import {
    schemaFormGroups,
    schemaNavigationErrors,
    schemaNestedErrors,
    schemaFieldErrorKey,
    schemaDimensionErrors,
    type SchemaPayloadMode,
} from './schemaFormState';
import type { ThemeValue } from '@/types/theme';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type {
    FormSchema,
    SchemaValues,
    SchemaValue,
    ChoiceOption,
    LogoPickerLabels,
} from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';

const props = defineProps<{
    schema: FormSchema | null;
    values: SchemaValues;
    translationFields: TranslationField[];
    payloadMode: SchemaPayloadMode;
    errors: Record<string, string>;
    busy: boolean;
    processing: boolean;
    idPrefix: string;
    iconCopy?: IconPickerCopy | null;
    logoCopy?: LogoPickerLabels | null;
    accentFallback?: string | null;
    themeFallback?: ThemeValue;
    mediaPreviews?: Record<string, string | null>;
}>();
const translations = defineModel<TranslationValues>('translations', {
    required: true,
});
defineEmits<{
    'update-field': [key: string, value: SchemaValue];
    'processing-field': [key: string, pending: boolean];
    'update-option-translations': [key: string, value: ChoiceOption[]];
}>();

const groups = computed(() =>
    schemaFormGroups(props.schema, props.payloadMode),
);
const navigationErrors = computed(() =>
    schemaNavigationErrors(props.errors, props.schema, props.payloadMode),
);
const translatableOptions = computed(
    () =>
        props.schema?.fields.filter(
            (field) => field.component === 'attribute-options',
        ) ?? [],
);
function choiceRows(value: SchemaValue | undefined): ChoiceOption[] {
    return Array.isArray(value)
        ? value.filter((item): item is ChoiceOption => typeof item === 'object')
        : [];
}
</script>
<template>
    <TranslatedFormTabs
        v-model:translations="translations"
        :fields="translationFields"
        :groups="groups"
        :errors="navigationErrors"
        :disabled="busy"
    >
        <template #default="{ group }">
            <SchemaFieldRenderer
                v-for="field in group.fields"
                :key="field.key"
                :id="idPrefix + '-' + field.key.replaceAll('_', '-')"
                :field="field"
                :form-values="values"
                :nested-errors="
                    schemaNestedErrors(errors, field.key, payloadMode)
                "
                :model-value="values[field.key] ?? null"
                :error="errors[schemaFieldErrorKey(field.key, payloadMode)]"
                :dimension-errors="
                    field.component === 'dimension'
                        ? schemaDimensionErrors(errors, field.key, payloadMode)
                        : undefined
                "
                :icon-copy="iconCopy"
                :logo-copy="logoCopy"
                :accent-fallback="accentFallback"
                :theme-fallback="themeFallback"
                :media-preview="mediaPreviews?.[field.key]"
                :disabled="processing"
                @update:model-value="$emit('update-field', field.key, $event)"
                @processing="$emit('processing-field', field.key, $event)"
            />
        </template>
        <template #translation-extra="{ locale }">
            <ChoiceOptionTranslationFields
                v-for="field in translatableOptions"
                :key="field.key"
                :id="idPrefix + '-' + field.key + '-translations'"
                :label="field.label"
                :model-value="choiceRows(values[field.key])"
                :locale="locale"
                :errors="schemaNestedErrors(errors, field.key, payloadMode)"
                :disabled="busy || field.readOnly || field.disabled"
                @update:model-value="
                    $emit('update-option-translations', field.key, $event)
                "
            />
        </template>
    </TranslatedFormTabs>
</template>
