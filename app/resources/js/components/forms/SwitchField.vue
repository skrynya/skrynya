<script setup lang="ts">
import FormField from '@/components/forms/FormField.vue';
import { Switch } from '@/components/ui/switch';

defineProps<{
    id: string;
    label: string;
    error?: string;
    disabled?: boolean;
}>();
const checked = defineModel<boolean>({ required: true });
</script>

<template>
    <FormField
        :id="id"
        :label="label"
        :error="error"
        class="rounded-lg border border-border p-3"
    >
        <template #label-action>
            <Switch
                :id="id"
                v-model="checked"
                :disabled="disabled"
                :aria-invalid="error ? true : undefined"
                :aria-describedby="error ? id + '-error' : undefined"
            />
        </template>
        <template v-if="$slots.description" #description>
            <slot name="description" />
        </template>
    </FormField>
</template>
