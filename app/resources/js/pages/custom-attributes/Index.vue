<script setup lang="ts">
import { computed } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import CustomAttributeCard from '@/components/custom-attributes/CustomAttributeCard.vue';
import CustomAttributeModal from '@/components/custom-attributes/CustomAttributeModal.vue';
import {
    attributeDirectoryConfig,
    useAttributeDirectory,
} from '@/components/custom-attributes/attributeDirectory';
import { index } from '@/routes/custom-attributes';
import type { AttributeDirectoryProps } from '@/types/custom-attributes';
const props = defineProps<AttributeDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'custom_attributes', href: index() }] },
});
const { filters, row, removing, open, search, filter, sort, reset, show } =
    useAttributeDirectory(props);
const config = computed(() => attributeDirectoryConfig(props, filters));
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="attributes"
        @create="show(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #card="{ row: attribute }"
            ><CustomAttributeCard
                :attribute="attribute"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="show(attribute)"
                @remove="show(attribute, true)"
        /></template>
        <template #dialogs
            ><CustomAttributeModal
                v-model:open="open"
                :context="props"
                :row="row"
                :removing="removing"
        /></template>
    </EntityDirectoryPage>
</template>
