<script setup lang="ts">
import { computed } from 'vue';
import InputField from './InputField.vue';
import ColorField from './ColorField.vue';
import SchemaSelectField from './SchemaSelectField.vue';
import { __ } from '@/composables/useTranslation';
import type {
    SchemaField,
    SchemaValues,
    SchemaValue,
    ChoiceOption,
} from '@/types/form-schema';

const props = defineProps<{
    id: string;
    field: SchemaField;
    values: SchemaValues;
    error?: string;
    disabled?: boolean;
}>();
const value = defineModel<SchemaValue>({ required: true });
const type = computed(() => props.values.type);
const selectField = computed<SchemaField | null>(() => {
    let options: SchemaField['options'];
    let choiceRows: ChoiceOption[] = [];
    if (type.value === 'country') options = props.field.options;
    else if (type.value === 'currency') {
        const entries = Array.isArray(props.field.props)
            ? null
            : props.field.props.currencyOptions;
        options = Array.isArray(entries)
            ? entries.filter(
                  (option): option is SchemaField['options'][number] =>
                      !!option &&
                      typeof option.value === 'string' &&
                      typeof option.label === 'string' &&
                      typeof option.disabled === 'boolean',
              )
            : [];
    } else if (type.value === 'boolean')
        options = [
            { value: '1', label: __('custom_attribute.yes'), disabled: false },
            { value: '0', label: __('custom_attribute.no'), disabled: false },
        ];
    else if (type.value === 'select' || type.value === 'multi_select') {
        choiceRows = (
            Array.isArray(props.values.options)
                ? (props.values.options as ChoiceOption[])
                : []
        ).filter((row) => typeof row === 'object' && !!row.value);
        options = choiceRows.map((row) => ({
            value: row.value,
            label: row.value,
            disabled: false,
        }));
    } else return null;
    return {
        ...props.field,
        component: 'select',
        options,
        props: {
            allowClear: true,
            ...(type.value === 'country'
                ? {
                      optionAvatarFallback: 'globe',
                      searchable: true,
                      optionAvatars: options.map(({ value }) => ({
                          value,
                          flag: String(value),
                      })),
                  }
                : choiceRows.some(
                        (row) => row.icon || row.color || row.foreground_color,
                    )
                  ? {
                        optionAvatarFallback: 'tag',
                        optionAvatars: choiceRows.map((row) => ({
                            value: row.value,
                            icon: row.icon,
                            color: row.color,
                            foregroundColor: row.foreground_color,
                        })),
                    }
                  : {}),
        },
    };
});
</script>

<template>
    <p
        v-if="type === 'dimension'"
        class="rounded-md bg-muted/40 p-3 text-sm text-muted-foreground"
    >
        {{ __('custom_attribute.dimension_default_note') }}
    </p>
    <ColorField
        v-else-if="type === 'color'"
        :id="id"
        :label="field.label"
        :model-value="typeof value === 'string' ? value : ''"
        :error="error"
        :disabled="disabled"
        allow-clear
        @update:model-value="value = $event || null"
    />
    <SchemaSelectField
        v-else-if="selectField"
        v-model="value"
        :id="id"
        :field="selectField"
        :error="error"
        :disabled="disabled"
    />
    <InputField
        v-else
        :id="id"
        :label="field.label"
        :model-value="
            typeof value === 'string' || typeof value === 'number' ? value : ''
        "
        :error="error"
        :disabled="disabled"
        :inputmode="type === 'number' ? 'decimal' : undefined"
        :placeholder="type === 'date' ? 'YYYY-MM-DD' : undefined"
        maxlength="255"
        @update:model-value="
            value =
                (type === 'number'
                    ? String($event).replace(',', '.')
                    : String($event)) || null
        "
    />
</template>
