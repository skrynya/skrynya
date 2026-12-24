<script setup lang="ts">
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import type { User } from '@/types/auth';
import type { WorkspaceCopy } from '@/types/workspace';
import WorkspaceMenuLink from './WorkspaceMenuLink.vue';
import { profileMenuLinks } from './profileMenuLinks';

const props = defineProps<{ user: User; copy: WorkspaceCopy }>();
const links = computed(() =>
    profileMenuLinks(props.copy, Boolean(props.user.email_verified_at)),
);
</script>

<template>
    <DropdownMenuContent
        align="end"
        class="min-w-48 rounded-lg border-gray-200 bg-white p-1 shadow-lg dark:border-gray-700/60 dark:bg-gray-800"
    >
        <DropdownMenuLabel class="min-w-0 px-3 py-2">
            <div
                class="max-w-60 truncate font-medium text-gray-800 dark:text-gray-100"
            >
                {{ user.name }}
            </div>
            <div
                class="max-w-60 truncate text-xs text-gray-500 dark:text-gray-400"
            >
                {{ user.email }}
            </div>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        <WorkspaceMenuLink
            v-for="link in links"
            :key="link.key"
            :href="link.href"
            :label="link.label"
            :icon="link.icon"
        />
        <DropdownMenuSeparator />
        <WorkspaceMenuLink
            :href="logout()"
            :label="copy.logout"
            icon="log-out"
            destructive
            @navigate="router.flushAll()"
        />
    </DropdownMenuContent>
</template>
