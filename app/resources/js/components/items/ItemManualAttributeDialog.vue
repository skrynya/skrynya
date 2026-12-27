<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import SchemaFieldRenderer from '@/components/forms/SchemaFieldRenderer.vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/items';
import { manualAttributeId, hasAttributeValue } from './itemManualAttributes';
import {
    schemaDimensionErrors,
    schemaDimensionValidation,
    schemaNestedErrors,
} from '@/components/forms/schemaFormState';
import type { SchemaField, SchemaValue } from '@/types/form-schema';

const props = defineProps<{
    fields: SchemaField[];
    organizationId: number;
    itemId: number;
    itemName: string;
}>();
const open = defineModel<boolean>('open', { required: true });
const selected = ref<SchemaValue>(null);
const form = useForm<{ value: SchemaValue }>({ value: null });
const field = computed(() =>
    props.fields.find(
        (candidate) => manualAttributeId(candidate) === Number(selected.value),
    ),
);
const selector = computed<SchemaField>(() => ({
    key: 'attribute',
    label: __('item.attributes'),
    component: 'select',
    order: 0,
    group: 'general',
    required: true,
    readOnly: false,
    disabled: false,
    translatable: false,
    placeholder: null,
    description: null,
    options: props.fields.map((candidate) => ({
        value: manualAttributeId(candidate)!,
        label: candidate.label,
        disabled: false,
    })),
    props: {
        searchable: true,
        optionAvatarFallback: 'sliders-horizontal',
        optionAvatars: props.fields.map((candidate) => ({
            value: manualAttributeId(candidate),
            icon: Array.isArray(candidate.props)
                ? undefined
                : candidate.props.attributeIcon,
        })),
    },
}));
const errors = computed(() => form.errors as Record<string, string>);
const dimensionErrors = computed(() =>
    field.value
        ? schemaDimensionValidation(
              { version: 1, mode: 'edit', fields: [field.value] },
              { [field.value.key]: form.value },
              'flat',
              __,
          )
        : {},
);
const valid = computed(
    () =>
        !!field.value &&
        hasAttributeValue(form.value) &&
        Object.keys(dimensionErrors.value).length === 0,
);
watch(open, (value) => {
    if (value) {
        selected.value = null;
        form.resetAndClearErrors();
    }
});
watch(selected, () => form.resetAndClearErrors());
function submit() {
    if (!field.value || !valid.value || form.processing) return;
    const id = manualAttributeId(field.value);
    if (id === null) return;
    form.transform(({ value }) => ({
        manual_attribute_ids: [id],
        [field.value!.key]: value,
    })).patch(
        update.url({ organization: props.organizationId, item: props.itemId }),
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
        :title="__('item.add_attribute')"
        :description="itemName"
        icon="sliders-horizontal"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :busy="form.processing"
        :submit-disabled="!valid"
        @submit="submit"
    >
        <SchemaSelectField
            id="manual-attribute"
            v-model="selected"
            :field="selector"
            :error="errors.manual_attribute_ids"
            :disabled="form.processing"
        />
        <SchemaFieldRenderer
            v-if="field"
            :key="field.key"
            id="manual-attribute-value"
            v-model="form.value"
            :field="{ ...field, required: true }"
            :error="errors[field.key]"
            :nested-errors="schemaNestedErrors(errors, field.key, 'flat')"
            :dimension-errors="
                schemaDimensionErrors(
                    { ...errors, ...dimensionErrors },
                    field.key,
                    'flat',
                )
            "
            :disabled="form.processing"
        />
        <InputError
            v-if="errors['manual_attribute_ids.0']"
            :message="errors['manual_attribute_ids.0']"
        />
    </FormDialog>
</template>
