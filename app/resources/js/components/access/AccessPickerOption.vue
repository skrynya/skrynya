<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import PermissionIconBadge from './PermissionIconBadge.vue';
import type { PickerItem } from './useAccessPicker';

defineProps<{
    id: string;
    option: PickerItem;
    grouped?: boolean;
    disabled?: boolean;
}>();
defineEmits<{ toggle: [id: number, checked: boolean] }>();
</script>

<template>
    <label
        :for="id"
        class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-700/50"
    >
        <Checkbox
            :id="id"
            :model-value="option.checked"
            :disabled="disabled || !option.assignable"
            @update:model-value="$emit('toggle', option.id, $event === true)"
        />
        <template v-if="grouped">
            <PermissionIconBadge
                :icon="option.presentation?.icon ?? 'key-round'"
                :tone="option.presentation?.tone"
                compact
            />
            <span class="min-w-0">
                <span class="block">{{ option.label }}</span>
                <span
                    class="block font-mono text-xs break-all text-muted-foreground"
                    >{{ option.name }}</span
                >
            </span>
        </template>
        <span v-else class="min-w-0 break-all">{{ option.name }}</span>
    </label>
</template>
