<script setup lang="ts">
import FormField from './FormField.vue';
import SchemaMultiSelectChips from './SchemaMultiSelectChips.vue';
import SchemaSearchDropdown from './SchemaSearchDropdown.vue';
import {
    useSchemaMultiSelect,
    type MultiSelectValue,
} from './useSchemaMultiSelect';
import type { SchemaField } from '@/types/form-schema';

const props = defineProps<{
    id: string;
    field: SchemaField;
    error?: string;
    disabled?: boolean;
}>();
const value = defineModel<MultiSelectValue[]>({ required: true });
const { search, fallback, selected, choices, toggle } = useSchemaMultiSelect(
    () => props.field,
    value,
    () => props.disabled,
);
</script>

<template>
    <FormField :id="id" :label="field.label" :error="error">
        <SchemaMultiSelectChips
            :options="selected"
            :fallback="fallback"
            :disabled="disabled"
            @remove="toggle"
        />
        <SchemaSearchDropdown
            :id="id"
            v-model:search="search"
            :options="choices"
            :fallback="fallback"
            :disabled="disabled"
            :error="error"
            :placeholder="field.placeholder"
            @choose="toggle"
        />
    </FormField>
</template>
