<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button, type ButtonVariants } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    name?: string;
    editable?: boolean;
    deletable?: boolean;
    compact?: boolean;
}>();
const emit = defineEmits<{ edit: []; remove: [] }>();
type Action = {
    key: string;
    label: string;
    icon: string;
    variant: ButtonVariants['variant'];
    visible: boolean;
    execute: () => void;
};
const actions = computed(() => {
    const items: Action[] = [
        {
            key: 'edit',
            label: __('access.edit'),
            icon: 'pencil',
            variant: 'ghost',
            visible: !!props.editable,
            execute: () => emit('edit'),
        },
        {
            key: 'delete',
            label: __('access.delete'),
            icon: 'trash-2',
            variant: 'ghost-destructive',
            visible: !!props.deletable,
            execute: () => emit('remove'),
        },
    ];
    return items.filter((action) => action.visible);
});
</script>

<template>
    <div v-if="actions.length" class="flex shrink-0 gap-1">
        <Button
            v-for="action in actions"
            :key="action.key"
            type="button"
            :variant="action.variant"
            size="icon"
            :title="action.label"
            :aria-label="name ? action.label + ': ' + name : action.label"
            @click="action.execute"
        >
            <DynamicIcon
                :name="action.icon"
                :class="compact ? 'size-4' : 'size-5'"
            />
        </Button>
    </div>
</template>
