<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';
import FormField from './FormField.vue';

const props = defineProps<{
    id: string;
    label: string;
    error?: string;
    disabled?: boolean;
    required?: boolean;
}>();
const color = defineModel<string>({ required: true });
const swatch = computed(() =>
    /^#[0-9a-fA-F]{6}$/.test(color.value) ? color.value : '#000000',
);
</script>

<template>
    <FormField :id="id" :label="label" :error="error">
        <div class="flex items-center gap-2">
            <input
                type="color"
                :value="swatch"
                :aria-label="props.label"
                :disabled="disabled"
                class="size-10 shrink-0 cursor-pointer rounded-lg border border-input bg-card p-1 focus-visible:ring-2 focus-visible:ring-ring"
                @input="color = ($event.target as HTMLInputElement).value"
            />
            <Input
                :id="id"
                :model-value="color"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
                :disabled="disabled"
                :required="required"
                maxlength="7"
                pattern="#[0-9a-fA-F]{6}"
                class="font-mono"
                @update:model-value="color = String($event)"
            />
        </div>
    </FormField>
</template>
