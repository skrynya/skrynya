<script setup lang="ts">
import CompactColorPicker from './CompactColorPicker.vue';
import IconPicker from '@/components/IconPicker.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { ChoiceOption } from '@/types/form-schema';
import { validOptionColor } from './choiceOptionEditor';
import { filledColorStyle } from '@/composables/useWorkspaceAccent';

defineProps<{
    id: string;
    row: ChoiceOption;
    iconCopy?: IconPickerCopy | null;
    selected?: boolean;
    invalid?: boolean;
    editDisabled?: boolean;
    disabled?: boolean;
    colorError?: string;
    foregroundError?: string;
}>();
defineEmits<{
    update: [patch: Partial<ChoiceOption>];
    edit: [];
    remove: [];
}>();
function chipStyle(color: string | null) {
    if (!color || !validOptionColor(color)) return undefined;
    return {
        backgroundColor: `color-mix(in srgb, ${color} 15%, var(--card))`,
        borderColor: `color-mix(in srgb, ${color} 55%, var(--border))`,
    };
}
</script>

<template>
    <div
        class="inline-flex max-w-full min-w-0 items-center gap-1 rounded-lg border border-border bg-card p-1 text-sm shadow-xs"
        :class="{
            'ring-2 ring-ring': selected,
            'ring-1 ring-error': invalid,
        }"
        :style="chipStyle(row.color)"
    >
        <IconPicker
            v-if="iconCopy"
            :model-value="row.icon ?? ''"
            :labels="iconCopy"
            fallback="tag"
            compact
            compact-small
            :show-help="false"
            allow-clear
            :disabled="disabled"
            @update:model-value="$emit('update', { icon: $event || null })"
        />
        <CompactColorPicker
            :id="id"
            :model-value="row.color"
            :label="__('custom_attribute.option_color')"
            :disabled="disabled"
            :error="colorError"
            small
            @update:model-value="$emit('update', { color: $event })"
        />
        <CompactColorPicker
            :id="id + '-foreground'"
            :model-value="row.foreground_color ?? null"
            :label="__('custom_attribute.option_foreground_color')"
            :disabled="disabled"
            :error="foregroundError"
            small
            foreground
            @update:model-value="$emit('update', { foreground_color: $event })"
        />
        <button
            type="button"
            :style="filledColorStyle(row.color, row.foreground_color)"
            class="min-w-0 rounded px-1 text-left font-medium wrap-anywhere hover:underline focus-visible:ring-2 focus-visible:ring-ring disabled:no-underline"
            :disabled="disabled || editDisabled"
            :title="__('custom_attribute.edit_option')"
            @click="$emit('edit')"
        >
            {{ row.value || __('custom_attribute.option_value') }}
        </button>
        <Button
            type="button"
            size="icon-sm"
            variant="ghost-destructive"
            :disabled="disabled"
            :aria-label="__('custom_attribute.remove_option')"
            @click="$emit('remove')"
        >
            <DynamicIcon name="x" class="size-4" />
        </Button>
    </div>
</template>
