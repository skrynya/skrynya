<script setup lang="ts">
import { computed } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import OrganizationCard from '@/components/organizations/OrganizationCard.vue';
import OrganizationModal from '@/components/organizations/OrganizationModal.vue';
import { organizationDirectoryConfig } from '@/components/organizations/organizationDirectoryConfig';
import { useOrganizationDirectory } from '@/components/organizations/useOrganizationDirectory';
import { index } from '@/routes/organizations';
import type { OrganizationDirectoryProps } from '@/types/organizations';

const props = defineProps<OrganizationDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'organizations', href: index() }] },
});
const {
    search,
    open,
    selected,
    busy,
    switching,
    switchTo,
    edit,
    applySearch,
    isMember,
    isActive,
} = useOrganizationDirectory(props);
const config = computed(() => organizationDirectoryConfig(props, busy.value));
</script>

<template>
    <EntityDirectoryPage
        v-model:query="search"
        :config="config"
        :page="organizations"
        @create="edit(null)"
        @search="applySearch"
    >
        <template #card="{ row }">
            <OrganizationCard
                :organization="row"
                :copy="copy"
                :can-edit="canEdit"
                :active="isActive(row.id)"
                :member="isMember(row.id)"
                :switching="switching"
                @edit="edit"
                @select="switchTo"
            />
        </template>
        <template #dialogs>
            <OrganizationModal
                v-if="canCreate || canEdit"
                v-model:open="open"
                :organization="selected"
                :copy="copy"
                :form-schemas="formSchemas"
                :icon-copy="iconCopy"
            />
        </template>
    </EntityDirectoryPage>
</template>
