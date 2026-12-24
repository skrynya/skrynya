<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    defaultAccentColor,
    validAccentColor,
} from '@/composables/useWorkspaceAccent';
import FormField from './FormField.vue';

const props = defineProps<{
    id: string;
    label?: string;
    fallback?: string | null;
    inherit?: boolean;
    error?: string;
    disabled?: boolean;
}>();
const color = defineModel<string | null>({ required: true });
const display = computed(() =>
    validAccentColor(color.value)
        ? color.value
        : props.fallback || defaultAccentColor,
);
</script>

<template>
    <FormField
        :id="id"
        :label="label ?? __('appearance.accent_color')"
        :error="error"
    >
        <div class="flex flex-wrap items-center gap-2">
            <input
                type="color"
                :value="display"
                :aria-label="__('appearance.accent_custom')"
                :disabled="disabled"
                class="size-10 shrink-0 cursor-pointer rounded-lg border border-input bg-card p-1 focus-visible:ring-2 focus-visible:ring-ring"
                @input="color = ($event.target as HTMLInputElement).value"
            />
            <Input
                :id="id"
                :model-value="color ?? ''"
                :placeholder="display"
                :aria-label="__('appearance.accent_hex')"
                :aria-invalid="!!error"
                :disabled="disabled"
                maxlength="7"
                pattern="#[0-9a-fA-F]{6}"
                class="w-28 font-mono"
                @update:model-value="color = String($event) || null"
            />
            <Button
                type="button"
                variant="ghost"
                :disabled="disabled || color === null"
                @click="color = null"
                >{{
                    __(
                        inherit
                            ? 'appearance.accent_inherit'
                            : 'appearance.accent_reset',
                    )
                }}</Button
            >
        </div>
    </FormField>
</template>
