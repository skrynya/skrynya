<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button, type ButtonVariants } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { DirectoryRowAction } from '@/types/ui';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const props = defineProps<{
    name?: string;
    editable?: boolean;
    deletable?: boolean;
    compact?: boolean;
    responsive?: boolean;
    additionalActions?: DirectoryRowAction[];
}>();
const emit = defineEmits<{ edit: []; remove: []; action: [key: string] }>();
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
        ...(props.additionalActions ?? []).map((action): Action => ({
            ...action,
            variant: 'ghost',
            visible: true,
            execute: () => emit('action', action.key),
        })),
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
    <div v-if="actions.length" class="flex shrink-0">
        <div
            v-if="responsive || additionalActions?.length"
            :class="
                additionalActions?.length ? undefined : '@min-[36rem]:hidden'
            "
        >
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        :aria-label="
                            name
                                ? __('common_ui.more_actions') + ': ' + name
                                : __('common_ui.more_actions')
                        "
                        :title="__('common_ui.more_actions')"
                    >
                        <DynamicIcon name="more-horizontal" class="size-5" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="theme-workspace">
                    <DropdownMenuItem
                        v-for="action in actions"
                        :key="action.key"
                        :variant="
                            action.variant === 'ghost-destructive'
                                ? 'destructive'
                                : 'default'
                        "
                        class="min-h-10 gap-3"
                        @select="action.execute"
                    >
                        <DynamicIcon :name="action.icon" class="size-4" />{{
                            action.label
                        }}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
        <div
            v-if="!additionalActions?.length"
            :class="
                responsive ? 'hidden gap-1 @min-[36rem]:flex' : 'flex gap-1'
            "
        >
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
    </div>
</template>
