import { computed, ref, watch, type Ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import type { FormDataConvertible } from '@inertiajs/core';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type {
    FormSchema,
    SchemaValues,
    SchemaValue,
    LogoPickerLabels,
} from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';
import { __ } from '@/composables/useTranslation';
import {
    validFormSchema,
    schemaValues,
    updateSchemaField,
    schemaTranslations,
    schemaFormPayload,
    schemaDimensionValidation,
    visibleSchema,
    unhandledSchemaErrors,
    type SchemaPayloadMode,
} from './schemaFormState';

type Options = Readonly<{
    schema: FormSchema | null;
    mode: FormSchema['mode'];
    initialValues: SchemaValues;
    translationFields: TranslationField[];
    initialTranslations: TranslationValues;
    payloadMode: SchemaPayloadMode;
    url: string;
    method: 'post' | 'patch' | 'put';
    icon: string;
    iconField?: string;
    onlyChanged?: boolean;
    iconCopy?: IconPickerCopy | null;
    logoCopy?: LogoPickerLabels | null;
    extraPayload?: Record<string, FormDataConvertible>;
}>;

export function useSchemaFormDialog(
    props: Options,
    open: Ref<boolean>,
    onSuccess: () => void,
) {
    const form = useForm<{
        values: SchemaValues;
        translations: TranslationValues;
    }>({
        values: {},
        translations: {},
    });
    const processingFields = ref<Set<string>>(new Set());
    const originalValues = ref<SchemaValues>({});
    const busy = computed(
        () => form.processing || processingFields.value.size > 0,
    );
    const valid = computed(() =>
        validFormSchema(props.schema, props.mode, {
            icons: !!props.iconCopy,
            logos: !!props.logoCopy,
        }),
    );
    const displayedSchema = computed(() =>
        visibleSchema(props.schema, form.values),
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
        form.values = updateSchemaField(props.schema, form.values, key, value);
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
        if (busy.value || !valid.value || !open.value || !hasChanges.value)
            return;
        if (Object.keys(dimensionValidation.value).length) {
            validationAttempt.value++;
            return;
        }
        validationAttempt.value = 0;
        form.transform(({ values, translations }) => ({
            ...schemaFormPayload(
                props.schema,
                values,
                props.payloadMode,
                props.translationFields,
                translations,
                props.onlyChanged ? originalValues.value : undefined,
            ),
            ...props.extraPayload,
        })).submit(props.method, props.url, {
            preserveScroll: true,
            onSuccess: () => {
                onSuccess();
                open.value = false;
            },
        });
    }

    return {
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
    };
}
