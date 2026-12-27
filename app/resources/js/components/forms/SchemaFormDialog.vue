<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from './FormDialog.vue';
import SchemaFieldRenderer from './SchemaFieldRenderer.vue';
import TranslatedFormTabs from './TranslatedFormTabs.vue';
import ChoiceOptionTranslationFields from './ChoiceOptionTranslationFields.vue';
import {
    validFormSchema,
    schemaValues,
    schemaFormGroups,
    schemaTranslations,
    schemaFormPayload,
    schemaFieldErrorKey,
    schemaDimensionErrors,
    schemaDimensionValidation,
    schemaNestedErrors,
    schemaNavigationErrors,
    visibleSchema,
    unhandledSchemaErrors,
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
const form = useForm<{ values: SchemaValues; translations: TranslationValues }>(
    {
        values: {},
        translations: {},
    },
);
const processingFields = ref<Set<string>>(new Set());
const originalValues = ref<SchemaValues>({});
const busy = computed(() => form.processing || processingFields.value.size > 0);
const valid = computed(() =>
    validFormSchema(props.schema, props.mode, {
        icons: !!props.iconCopy,
        logos: !!props.logoCopy,
    }),
);
const displayedSchema = computed(() =>
    visibleSchema(props.schema, form.values),
);
const groups = computed(() =>
    schemaFormGroups(displayedSchema.value, props.payloadMode),
);
const validationAttempt = ref(0);
const dimensionValidation = computed(() =>
    schemaDimensionValidation(
        displayedSchema.value,
        form.values,
        props.payloadMode,
        __,
    ),
);
const errors = computed(() => ({
    ...(form.errors as Record<string, string>),
    ...(validationAttempt.value ? dimensionValidation.value : {}),
}));
const navigationErrors = computed(() =>
    schemaNavigationErrors(
        errors.value,
        displayedSchema.value,
        props.payloadMode,
    ),
);
const translatableOptions = computed(
    () =>
        displayedSchema.value?.fields.filter(
            (field) => field.component === 'attribute-options',
        ) ?? [],
);
function choiceRows(value: SchemaValue | undefined): ChoiceOption[] {
    return Array.isArray(value)
        ? value.filter((item): item is ChoiceOption => typeof item === 'object')
        : [];
}
const otherErrors = computed(() =>
    unhandledSchemaErrors(
        errors.value,
        props.schema,
        props.payloadMode,
        props.translationFields,
    ),
);
const headingIcon = computed(() => {
    const icon = props.iconField ? form.values[props.iconField] : null;
    return typeof icon === 'string' && icon ? icon : props.icon;
});

watch(
    open,
    (value) => {
        form.clearErrors();
        validationAttempt.value = 0;
        processingFields.value = new Set();
        form.values = value
            ? schemaValues(props.schema, props.initialValues)
            : {};
        originalValues.value = props.onlyChanged
            ? JSON.parse(JSON.stringify(form.values))
            : {};
        form.translations = value
            ? schemaTranslations(
                  props.translationFields,
                  props.initialTranslations,
              )
            : {};
    },
    { immediate: true },
);

function processing(key: string, pending: boolean) {
    const next = new Set(processingFields.value);
    if (pending) next.add(key);
    else next.delete(key);
    processingFields.value = next;
}

function updateField(key: string, value: SchemaValue) {
    if (value !== form.values[key]) {
        for (const field of props.schema?.fields ?? []) {
            if (
                !Array.isArray(field.props) &&
                field.props.resetOnChange === key
            )
                form.values[field.key] = null;
        }
    }
    form.values[key] = value;
}

const hasChanges = computed(
    () =>
        !props.onlyChanged ||
        Object.keys(
            schemaFormPayload(
                props.schema,
                form.values,
                props.payloadMode,
                props.translationFields,
                form.translations,
                originalValues.value,
            ),
        ).length > 0,
);

function submit() {
    if (busy.value || !valid.value || !open.value || !hasChanges.value) return;
    if (Object.keys(dimensionValidation.value).length) {
        validationAttempt.value++;
        return;
    }
    validationAttempt.value = 0;
    form.transform(({ values, translations }) =>
        schemaFormPayload(
            props.schema,
            values,
            props.payloadMode,
            props.translationFields,
            translations,
            props.onlyChanged ? originalValues.value : undefined,
        ),
    ).submit(props.method, props.url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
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
        <TranslatedFormTabs
            v-if="open && schema"
            v-model:translations="form.translations"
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
                    :form-values="form.values"
                    :nested-errors="
                        schemaNestedErrors(errors, field.key, payloadMode)
                    "
                    :model-value="form.values[field.key] ?? null"
                    :error="errors[schemaFieldErrorKey(field.key, payloadMode)]"
                    :dimension-errors="
                        field.component === 'dimension'
                            ? schemaDimensionErrors(
                                  errors,
                                  field.key,
                                  payloadMode,
                              )
                            : undefined
                    "
                    :icon-copy="iconCopy"
                    :logo-copy="logoCopy"
                    :accent-fallback="accentFallback"
                    :theme-fallback="themeFallback"
                    :media-preview="mediaPreviews?.[field.key]"
                    :disabled="form.processing"
                    @update:model-value="updateField(field.key, $event)"
                    @processing="processing(field.key, $event)"
                />
            </template>
            <template #translation-extra="{ locale }">
                <ChoiceOptionTranslationFields
                    v-for="field in translatableOptions"
                    :key="field.key"
                    :id="idPrefix + '-' + field.key + '-translations'"
                    :label="field.label"
                    :model-value="choiceRows(form.values[field.key])"
                    :locale="locale"
                    :errors="schemaNestedErrors(errors, field.key, payloadMode)"
                    :disabled="busy || field.readOnly || field.disabled"
                    @update:model-value="form.values[field.key] = $event"
                />
            </template>
        </TranslatedFormTabs>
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
