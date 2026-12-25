<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import InputField from './InputField.vue';
import FormField from './FormField.vue';
import { updateDimension, validateDimension } from './dimensionEditor';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { __ } from '@/composables/useTranslation';
import type { SchemaField } from '@/types/form-schema';
import {
    dimensionAxes,
    type DimensionKey,
    type DimensionValue,
} from '@/types/measurements';

const props = defineProps<{
    id: string;
    label: string;
    options: SchemaField['options'];
    defaultUnit?: string;
    min?: number;
    max?: number;
    precision?: number;
    disabled?: boolean;
    error?: string;
    errors?: Partial<Record<DimensionKey, string>>;
}>();
const value = defineModel<DimensionValue | null>({ required: true });
const unit = computed(
    () =>
        value.value?.unit ??
        props.defaultUnit ??
        String(props.options[0]?.value ?? ''),
);

const localErrors = computed(() =>
    validateDimension(
        value.value,
        {
            min: props.min,
            max: props.max,
            precision: props.precision,
            units: props.options
                .filter((option) => !option.disabled)
                .map((option) => String(option.value)),
        },
        __,
    ),
);

function update(key: DimensionKey, next: string | number) {
    value.value = updateDimension(value.value, key, next, unit.value);
}
</script>

<template>
    <fieldset
        :disabled="disabled"
        :aria-describedby="error ? id + '-error' : undefined"
        class="min-w-0 space-y-3"
    >
        <legend class="sr-only">{{ label }}</legend>
        <div class="grid grid-cols-1 gap-4 min-[360px]:grid-cols-2">
            <InputField
                v-for="axis in dimensionAxes"
                :id="id + '-' + axis"
                :key="axis"
                :label="__('measurements.' + axis)"
                :model-value="value?.[axis] ?? ''"
                :error="localErrors[axis] ?? errors?.[axis]"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                :disabled="disabled"
                @update:model-value="update(axis, $event)"
            />
            <FormField
                :id="id + '-unit'"
                :label="__('measurements.unit')"
                :error="localErrors.unit ?? errors?.unit"
            >
                <Select
                    :model-value="unit"
                    :disabled="disabled"
                    @update:model-value="update('unit', String($event))"
                >
                    <SelectTrigger
                        :id="id + '-unit'"
                        class="w-full"
                        :aria-invalid="!!(localErrors.unit ?? errors?.unit)"
                        :aria-describedby="
                            (localErrors.unit ?? errors?.unit)
                                ? id + '-unit-error'
                                : undefined
                        "
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in options"
                            :key="option.value"
                            :value="String(option.value)"
                            :disabled="option.disabled"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </FormField>
        </div>
        <InputError v-if="error" :id="id + '-error'" :message="error" />
    </fieldset>
</template>
