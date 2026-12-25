<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';

defineProps<{ canEdit: boolean; canDelete: boolean }>();
const emit = defineEmits<{ edit: []; remove: [] }>();
</script>

<template>
    <Button
        v-if="canEdit"
        type="button"
        variant="outline"
        @click="emit('edit')"
    >
        <DynamicIcon name="pencil" />{{ __('access.edit') }}
    </Button>
    <DropdownMenu v-if="canDelete">
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="outline"
                size="icon"
                :aria-label="__('common_ui.more_actions')"
            >
                <DynamicIcon name="more-horizontal" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="theme-workspace">
            <DropdownMenuItem variant="destructive" @select="emit('remove')">
                <DynamicIcon name="trash-2" />{{ __('access.delete') }}
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
