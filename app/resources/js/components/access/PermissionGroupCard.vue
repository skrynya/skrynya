<script setup lang="ts">
import { Collapsible, CollapsibleContent } from '@/components/ui/collapsible';
import PermissionGroupHeader from './PermissionGroupHeader.vue';
import PermissionRow from './PermissionRow.vue';
import type { PermissionGroup } from './usePermissionGroups';

defineProps<{ group: PermissionGroup; open: boolean }>();
defineEmits<{ 'update:open': [value: boolean] }>();
</script>

<template>
    <Collapsible
        as="section"
        :open="open"
        class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700/60 dark:bg-gray-800"
        @update:open="$emit('update:open', $event)"
    >
        <PermissionGroupHeader
            :icon="group.icon"
            :label="group.label"
            :count="group.items.length"
            :open="open"
        />
        <CollapsibleContent>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700/60">
                <PermissionRow
                    v-for="permission in group.items"
                    :key="permission.id"
                    :permission="permission"
                />
            </ul>
        </CollapsibleContent>
    </Collapsible>
</template>
