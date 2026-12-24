<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { CollapsibleTrigger } from '@/components/ui/collapsible';
import { __ } from '@/composables/useTranslation';
import PermissionIconBadge from './PermissionIconBadge.vue';
import type { PickerGroup } from './useAccessPicker';

const props = defineProps<{
    group: Pick<
        PickerGroup,
        'key' | 'label' | 'icon' | 'canToggle' | 'allSelected'
    >;
    disabled?: boolean;
    open: boolean;
}>();

defineEmits<{ toggleGroup: [] }>();

const actionLabel = computed(() =>
    props.group.allSelected
        ? __('access.clear_group')
        : __('access.select_group'),
);
</script>

<template>
    <div
        class="flex items-center justify-between gap-2 rounded-md bg-gray-100 px-2 py-1 dark:bg-gray-700"
    >
        <CollapsibleTrigger as-child>
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 rounded text-left text-xs font-semibold focus-visible:ring-2 focus-visible:ring-brand-tint focus-visible:outline-none"
            >
                <DynamicIcon
                    name="chevron-down"
                    class="size-4 shrink-0 text-muted-foreground transition-transform"
                    :class="{ 'rotate-180': open }"
                />
                <PermissionIconBadge :icon="group.icon" tone="brand" compact />
                <span class="min-w-0 break-words">{{ group.label }}</span>
            </button>
        </CollapsibleTrigger>
        <Button
            type="button"
            size="sm"
            variant="ghost"
            :disabled="disabled || !group.canToggle"
            @click="$emit('toggleGroup')"
        >
            {{ actionLabel }}
        </Button>
    </div>
</template>
