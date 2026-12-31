<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import ShelfDetails from '@/components/shelves/ShelfDetails.vue';
import ShelfEditDialog from '@/components/shelves/ShelfEditDialog.vue';
import {
    shelfDetailConfig,
    shelfRoute,
} from '@/components/shelves/shelfDetailPresentation';
import type { ShelfDetailProps } from '@/types/shelves';
import { __ } from '@/composables/useTranslation';

const props = defineProps<ShelfDetailProps>();
const target = computed(() => shelfRoute(props));
const config = computed(() => shelfDetailConfig(props, __));
const editOpen = ref(false);
watch(
    [
        () => props.organization.id,
        () => props.equipment.id,
        () => props.shelf.id,
    ],
    () => {
        editOpen.value = false;
    },
    { flush: 'sync' },
);
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: organization.id,
            record: { type: 'shelf', id: shelf.id },
        }"
        @edit="editOpen = true"
    >
        <template #header
            ><DimensionSummary :value="shelf.dimensions"
        /></template>
        <template #section="{ active }"
            ><ShelfDetails v-bind="props" :active="active" :target="target"
        /></template>
        <template #dialogs>
            <ShelfEditDialog
                v-if="canEditShelf"
                v-model:open="editOpen"
                :schema="schema"
                :shelf="shelf"
                :target="target"
            />
        </template>
    </EntityDetailsPage>
</template>
