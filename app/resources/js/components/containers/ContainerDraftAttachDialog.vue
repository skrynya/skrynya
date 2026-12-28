<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import { __ } from '@/composables/useTranslation';
import { selectSchemaField } from '@/components/forms/selectSchemaField';
import type { SchemaField, SchemaValue } from '@/types/form-schema';

const props = defineProps<{
    organizationName: string;
    options: SchemaField['options'];
    busy: boolean;
    valid: boolean;
    error: string;
}>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ submit: [container: number] }>();
const target = ref<SchemaValue>(null);
const selected = computed(() => {
    if (typeof target.value !== 'number' && typeof target.value !== 'string')
        return null;
    const id = Number(target.value);
    return Number.isSafeInteger(id) &&
        id > 0 &&
        props.options.some(
            (option) => Number(option.value) === id && !option.disabled,
        )
        ? id
        : null;
});
watch(
    () => props.options,
    () => {
        if (selected.value === null) target.value = null;
    },
);
const field = computed(() =>
    selectSchemaField(
        'container',
        __('container.choose_container'),
        props.options,
        {
            searchable: true,
            optionAvatarFallback: 'box',
        },
    ),
);
function submit() {
    if (selected.value !== null && props.valid && !props.busy)
        emit('submit', selected.value);
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="__('container.attach_existing')"
        :description="organizationName"
        icon="box"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :busy="busy"
        :submit-disabled="selected === null || !valid"
        @submit="submit"
    >
        <SchemaSelectField
            v-model="target"
            id="draft-target"
            :field="field"
            :disabled="busy"
        />
        <p v-if="error" role="alert" class="text-sm text-error-text">
            {{ error }}
        </p>
    </FormDialog>
</template>
