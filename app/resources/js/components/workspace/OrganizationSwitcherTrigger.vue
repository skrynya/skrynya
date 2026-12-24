<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import type { WorkspaceCopy, WorkspaceOrganization } from '@/types/workspace';
import OrganizationAvatar from './OrganizationAvatar.vue';

defineProps<{
    current?: WorkspaceOrganization;
    copy: WorkspaceCopy;
    expanded: boolean;
    disabled: boolean;
}>();
</script>

<template>
    <DropdownMenuTrigger as-child :disabled="disabled">
        <Button
            type="button"
            variant="ghost"
            size="auto"
            :aria-label="copy.switch_organization"
            :title="current?.name ?? copy.no_organization"
            class="flex w-full min-w-0 items-center justify-start gap-2 rounded-lg border border-gray-200 px-1 py-1.5 text-left outline-none hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-brand-tint disabled:opacity-60 dark:border-gray-700/60 dark:hover:bg-gray-700/40"
            :class="expanded ? 'px-2' : 'justify-center border-transparent'"
        >
            <OrganizationAvatar :organization="current" />
            <div v-if="expanded" class="min-w-0 flex-1">
                <div class="text-[10px] font-medium text-gray-400 uppercase">
                    {{ copy.organization }}
                </div>
                <div
                    class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100"
                >
                    {{ current?.name ?? copy.no_organization }}
                </div>
            </div>
            <DynamicIcon
                v-if="expanded"
                name="chevrons-up-down"
                class="size-4 shrink-0 text-gray-400"
            />
        </Button>
    </DropdownMenuTrigger>
</template>
