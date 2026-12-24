<script setup lang="ts">
import { Collapsible, CollapsibleContent } from '@/components/ui/collapsible';
import AccessPickerGroupHeader from './AccessPickerGroupHeader.vue';
import AccessPickerOption from './AccessPickerOption.vue';
import type { PickerGroup } from './useAccessPicker';

defineProps<{
    group: PickerGroup;
    pickerId: string;
    grouped?: boolean;
    disabled?: boolean;
    open: boolean;
}>();

defineEmits<{
    'update:open': [value: boolean];
    toggle: [id: number, checked: boolean];
    toggleGroup: [];
}>();
</script>

<template>
    <Collapsible
        :open="open"
        class="space-y-1"
        @update:open="$emit('update:open', $event)"
    >
        <AccessPickerGroupHeader
            v-if="group.key"
            :group="group"
            :open="open"
            :disabled="disabled"
            @toggle-group="$emit('toggleGroup')"
        />

        <CollapsibleContent>
            <AccessPickerOption
                v-for="option in group.items"
                :key="option.id"
                :id="pickerId + '-' + option.id"
                :option="option"
                :grouped="grouped"
                :disabled="disabled"
                @toggle="(id, checked) => $emit('toggle', id, checked)"
            />
        </CollapsibleContent>
    </Collapsible>
</template>
