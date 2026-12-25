<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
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
    automatic?: boolean;
    automaticSample?: string;
    error?: string;
    disabled?: boolean;
}>();
const color = defineModel<string | null>({ required: true });
const resetLabel = computed(() =>
    __(
        props.inherit
            ? 'appearance.accent_inherit'
            : props.automatic
              ? 'appearance.theme_automatic_contrast'
              : 'appearance.accent_reset',
    ),
);
const valueStatus = computed(() =>
    __(
        color.value !== null
            ? 'appearance.theme_color_custom'
            : props.automatic && !props.fallback
              ? 'appearance.theme_color_auto'
              : props.inherit
                ? 'appearance.theme_color_inherited'
                : 'appearance.theme_color_default',
    ),
);
const display = computed(() =>
    validAccentColor(color.value)
        ? color.value
        : props.fallback || props.automaticSample || defaultAccentColor,
);
</script>

<template>
    <FormField
        :id="id"
        :label="label ?? __('appearance.accent_color')"
        :error="error"
        label-class="min-w-0 leading-snug"
    >
        <template #label-action>
            <span
                class="ml-2 shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium sm:text-xs"
                :class="
                    color === null
                        ? 'bg-muted text-muted-foreground'
                        : 'bg-brand-tint/10 text-brand'
                "
                :title="color === null ? resetLabel : valueStatus"
                >{{ valueStatus }}</span
            >
        </template>
        <div
            class="grid grid-cols-[2.5rem_minmax(0,1fr)_2.5rem] items-center gap-2"
        >
            <input
                type="color"
                :value="display"
                :aria-label="__('appearance.accent_custom')"
                :disabled="disabled"
                class="size-10 shrink-0 cursor-pointer appearance-none rounded-lg border border-input bg-card p-1 shadow-xs focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed [&::-moz-color-swatch]:rounded-md [&::-moz-color-swatch]:border-0 [&::-webkit-color-swatch]:rounded-md [&::-webkit-color-swatch]:border-0 [&::-webkit-color-swatch-wrapper]:p-0"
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
                class="h-10 w-full min-w-0 font-mono"
                @update:model-value="color = String($event) || null"
            />
            <Button
                type="button"
                variant="outline"
                size="icon-lg"
                :aria-label="resetLabel"
                :title="resetLabel"
                :disabled="disabled || color === null"
                @click="color = null"
            >
                <DynamicIcon name="rotate-ccw" class="size-4" />
            </Button>
        </div>
    </FormField>
</template>
