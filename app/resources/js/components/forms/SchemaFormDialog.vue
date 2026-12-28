<script setup lang="ts">
import type { FormDataConvertible } from '@inertiajs/core';
import FormDialog from './FormDialog.vue';
import SchemaFormSections from './SchemaFormSections.vue';
import { useSchemaFormDialog } from './useSchemaFormDialog';
import type { SchemaPayloadMode } from './schemaFormState';
import type { ThemeValue } from '@/types/theme';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type {
    FormSchema,
    SchemaValues,
    LogoPickerLabels,
} from '@/types/form-schema';
import { __ } from '@/composables/useTranslation';
import type { TranslationField, TranslationValues } from '@/types/translations';

const props = withDefaults(
    defineProps<{
        schema: FormSchema | null;
        mode: FormSchema['mode'];
        initialValues: SchemaValues;
        translationFields?: TranslationField[];
        initialTranslations?: TranslationValues;
        payloadMode?: SchemaPayloadMode;
        url: string;
        method: 'post' | 'patch' | 'put';
        title: string;
        description: string;
        icon: string;
        iconField?: string;
        cancelLabel: string;
        submitLabel: string;
        actionIcon?: string;
        idPrefix?: string;
        wide?: boolean;
        onlyChanged?: boolean;
        iconCopy?: IconPickerCopy | null;
        logoCopy?: LogoPickerLabels | null;
        accentFallback?: string | null;
        themeFallback?: ThemeValue;
        mediaPreviews?: Record<string, string | null>;
        extraPayload?: Record<string, FormDataConvertible>;
    }>(),
    {
        idPrefix: 'schema',
        actionIcon: 'check',
        wide: false,
        payloadMode: 'flat',
        translationFields: () => [],
        initialTranslations: () => ({}),
    },
);

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ success: [] }>();
const {
    form,
    busy,
    valid,
    displayedSchema,
    errors,
    otherErrors,
    headingIcon,
    processing,
    updateField,
    hasChanges,
    submit,
} = useSchemaFormDialog(props, open, () => emit('success'));
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="title"
        :description="description"
        :icon="headingIcon"
        :cancel-label="cancelLabel"
        :submit-label="submitLabel"
        :action-icon="actionIcon"
        :wide="wide"
        :busy="busy"
        :submit-disabled="!valid || !hasChanges"
        @submit="submit"
    >
        <SchemaFormSections
            v-if="open && schema"
            v-model:translations="form.translations"
            :schema="displayedSchema"
            :values="form.values"
            :translation-fields="translationFields"
            :payload-mode="payloadMode"
            :errors="errors"
            :busy="busy"
            :processing="form.processing"
            :id-prefix="idPrefix"
            :icon-copy="iconCopy"
            :logo-copy="logoCopy"
            :accent-fallback="accentFallback"
            :theme-fallback="themeFallback"
            :media-previews="mediaPreviews"
            @update-field="updateField"
            @processing-field="processing"
            @update-option-translations="
                (key, value) => (form.values[key] = value)
            "
        />
        <p v-if="!valid" class="text-sm text-error-text" role="alert">
            {{ __('system_settings.unsupported_component') }}
        </p>
        <p
            v-for="(error, key) in otherErrors"
            :key="key"
            class="text-sm text-error-text"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
