<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import PermissionGroups from '@/components/access/PermissionGroups.vue';
import AccessRows from '@/components/access/AccessRows.vue';
import AccessModal from '@/components/access/AccessModal.vue';
import DirectorySearchBar from '@/components/directory/DirectorySearchBar.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { AccessPanelProps } from '@/types/access';
import { useAccessPanel } from './useAccessPanel';

const props = defineProps<
    AccessPanelProps & { indexUrl: string; tab?: string; embedded?: boolean }
>();
const {
    title,
    createLabel,
    isPermissions,
    resultCount,
    searchValue,
    open,
    selected,
    removing,
    create,
    edit,
    remove,
    search,
} = useAccessPanel(props);
</script>

<template>
    <section class="min-w-0">
        <header
            v-if="!embedded"
            class="mb-5 flex flex-wrap items-center justify-between gap-3"
        >
            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100">
                {{ title }}
            </h2>
            <Button
                v-if="canCreate && createLabel"
                variant="outline"
                size="sm"
                @click="create"
            >
                <DynamicIcon name="plus" class="size-4" />
                {{ createLabel }}
            </Button>
        </header>

        <h2 v-if="embedded" class="sr-only">{{ title }}</h2>
        <DirectorySearchBar
            v-model="searchValue"
            :result-count="resultCount"
            @search="search"
        >
            <template v-if="embedded && canCreate && createLabel" #actions>
                <Button variant="outline" size="sm" @click="create">
                    <DynamicIcon name="plus" class="size-4" />
                    {{ createLabel }}
                </Button>
            </template>
        </DirectorySearchBar>

        <p
            v-if="isPermissions"
            class="mb-5 rounded-lg border border-brand-tint/20 bg-brand-tint/5 p-4 text-sm text-muted-foreground"
        >
            {{ __('access.permission_notice') }}
        </p>

        <PermissionGroups v-if="isPermissions" :rows="rows.data" />
        <AccessRows
            v-else
            :kind="kind"
            :rows="rows.data"
            @edit="edit"
            @remove="remove"
        />
        <DirectoryPagination :page="rows" />
    </section>

    <AccessModal
        v-model:open="open"
        :kind="kind"
        :organization="organization"
        :row="selected"
        :roles="roles"
        :permissions="permissions"
        :removing="removing"
        :delete-dialog="deleteDialog"
        :icon-copy="iconCopy"
    />
</template>
