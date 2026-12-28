<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { __ } from '@/composables/useTranslation';
import type {
    MultiSelectOption,
    MultiSelectValue,
} from './useSchemaMultiSelect';

defineProps<{
    options: MultiSelectOption[];
    fallback: string | null;
    disabled?: boolean;
}>();
defineEmits<{ remove: [value: MultiSelectValue] }>();
</script>

<template>
    <div v-if="options.length" class="flex flex-wrap gap-2">
        <Badge
            v-for="option in options"
            :key="option.value"
            variant="outline"
            class="max-w-full gap-1.5 py-1"
        >
            <DynamicIcon
                v-if="
                    fallback &&
                    !option.image &&
                    !option.flag &&
                    !option.color &&
                    !option.foregroundColor
                "
                :name="option.icon"
                :fallback="fallback"
                class="size-3.5 shrink-0 text-brand"
            />
            <WorkspaceAvatar
                v-else-if="fallback"
                :image="option.image"
                :icon="option.icon"
                :flag="option.flag"
                :color="option.color"
                :foreground-color="option.foregroundColor"
                :fallback="fallback"
                size="small"
                cover
            />
            <span class="truncate">{{ option.label }}</span>
            <button
                type="button"
                :disabled="disabled"
                :aria-label="
                    __('custom_attribute.remove_option') + ': ' + option.label
                "
                class="rounded p-0.5 hover:bg-muted"
                @click="$emit('remove', option.value)"
            >
                <DynamicIcon name="x" class="size-3.5" />
            </button>
        </Badge>
    </div>
</template>
