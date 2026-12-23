<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { useAttrs, useTemplateRef } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Input } from '@/components/ui/input';
import FormField from './FormField.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        type?: string;
        error?: string;
        modelValue?: string | number;
        autofocus?: boolean;
        fieldClass?: HTMLAttributes['class'];
        labelClass?: HTMLAttributes['class'];
        errorClass?: HTMLAttributes['class'];
    }>(),
    { type: 'text', autofocus: false },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number];
}>();

const attrs = useAttrs();
const input = useTemplateRef('input');
const password = useTemplateRef('password');
const bindings = () => ({
    id: props.id,
    modelValue: props.modelValue,
    'onUpdate:modelValue': (value: string | number) =>
        emit('update:modelValue', value),
    'aria-invalid': props.error ? true : attrs['aria-invalid'],
    'aria-describedby':
        [attrs['aria-describedby'], props.error ? `${props.id}-error` : null]
            .filter(Boolean)
            .join(' ') || undefined,
});

defineExpose({
    focus: () => {
        if (props.type === 'password') {
            password.value?.focus();
        } else {
            input.value?.$el?.focus();
        }
    },
});
</script>

<template>
    <FormField
        :id="id"
        :label="label"
        :error="error"
        :class="fieldClass"
        :label-class="labelClass"
        :error-class="errorClass"
    >
        <template v-if="$slots['label-action']" #label-action>
            <slot name="label-action" />
        </template>
        <PasswordInput
            v-if="type === 'password'"
            ref="password"
            v-bind="{ ...$attrs, ...bindings() }"
            :autofocus="autofocus"
        />
        <Input
            v-else
            ref="input"
            v-focus="autofocus"
            v-bind="{ ...$attrs, ...bindings() }"
            :type="type"
        />
        <template v-if="$slots.description" #description>
            <slot name="description" />
        </template>
    </FormField>
</template>
