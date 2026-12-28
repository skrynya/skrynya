<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import ContainerCard from '@/components/containers/ContainerCard.vue';
import ContainerModal from '@/components/containers/ContainerModal.vue';
import { useContainerDirectory } from '@/components/containers/useContainerDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { __ } from '@/composables/useTranslation';
import { draft } from '@/routes/containers';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { ContainerDirectoryProps, ContainerRow } from '@/types/containers';

const props = defineProps<ContainerDirectoryProps>();
const { config, filters, search, sort, filter, reset } =
    useContainerDirectory(props);
const { editor, showEditor } = useDirectoryEditor<ContainerRow>(props);
</script>

<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="records"
        @create="showEditor(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #toolbar>
            <Button v-if="canPrepareContainer" as-child variant="outline">
                <Link :href="draft.url(props.organization.id)"
                    ><DynamicIcon name="package-plus" />{{
                        __('container.draft')
                    }}
                    ({{ containerDraftCount ?? 0 }})</Link
                >
            </Button>
        </template>
        <template #card="{ row: container }"
            ><ContainerCard
                :row="container"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="showEditor(container)"
                @remove="showEditor(container, true)"
        /></template>
        <template #dialogs
            ><ContainerModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
        /></template>
    </EntityDirectoryPage>
</template>
