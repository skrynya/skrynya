<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { OrganizationCopy } from '@/types/organizations';

const props = defineProps<{
    copy: Pick<OrganizationCopy, 'switch' | 'edit'>;
    canEdit: boolean;
    isMember: boolean;
    isActive: boolean;
    switching: boolean;
}>();
const emit = defineEmits<{ edit: []; select: [] }>();

const actions = computed(() =>
    [
        {
            key: 'select',
            visible: props.isMember && !props.isActive,
            label: props.copy.switch,
            icon: 'chevrons-up-down',
            variant: 'default',
            disabled: props.switching,
            execute: () => emit('select'),
        },
        {
            key: 'edit',
            visible: props.canEdit,
            label: props.copy.edit,
            icon: 'pencil',
            variant: 'outline',
            disabled: false,
            execute: () => emit('edit'),
        },
    ].filter((action) => action.visible),
);
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-center gap-2 sm:justify-end"
    >
        <Button
            v-for="action in actions"
            :key="action.key"
            type="button"
            :variant="action.variant === 'outline' ? 'outline' : 'default'"
            :disabled="action.disabled"
            @click="action.execute"
        >
            <DynamicIcon :name="action.icon" class="size-4" />
            {{ action.label }}
        </Button>
    </div>
</template>
