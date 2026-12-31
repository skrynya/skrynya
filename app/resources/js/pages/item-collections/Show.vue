<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
import CollectionItemsPanel from '@/components/collections/CollectionItemsPanel.vue';
import CollectionModal from '@/components/collections/CollectionModal.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import {
    index,
    organization as list,
    destroy,
} from '@/routes/item-collections';
import type { CollectionShow } from '@/types/collections';
import type { EntityDetailsConfig } from '@/types/entity-pages';
const props = defineProps<CollectionShow>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'collections', href: index() }] },
});
const open = ref(false),
    deleting = ref(false);
watch([() => props.organization.id, () => props.record.id], () => {
    open.value = false;
    deleting.value = false;
});
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.name,
    backLabel: __('collection.title'),
    backHref: list(props.organization.id),
    wide: true,
    hero: {
        active: props.record.isActive,
        image: props.record.image,
        cover: props.record.imageHeader,
        icon: props.record.icon,
        color: props.record.color,
        fallback: 'disc',
        avatarCover: true,
    },
    actions: { canEdit: props.canEdit, canDelete: props.canDelete },
}));
</script>
<template>
    <EntityDetailsPage
        :config="config"
        @edit="open = true"
        @remove="deleting = true"
    >
        <template #header
            ><div
                class="flex flex-wrap items-center justify-center gap-2 sm:justify-start"
            >
                <EntityStatusBadge :active="record.isActive" /><span
                    v-if="record.code"
                    class="text-sm text-muted-foreground"
                    >{{ record.code }}</span
                >
            </div></template
        >
        <template #before
            ><p
                v-if="record.description"
                class="rounded-xl border border-border bg-card p-4 text-sm whitespace-pre-wrap"
            >
                {{ record.description }}
            </p></template
        >
        <template #section
            ><CollectionItemsPanel
                v-if="items"
                :key="record.id"
                :organization="organization.id"
                :collection="record.id"
                :page="items"
                :can-manage="canManageItems"
        /></template>
        <template #dialogs
            ><CollectionModal
                v-model:open="open"
                :context="props"
                :row="record"
            />
            <DeleteConfirmationDialog
                v-if="deleteConfirmation"
                v-model:open="deleting"
                :definition="deleteConfirmation"
                :name="record.name"
                :url="
                    destroy.url({
                        organization: organization.id,
                        collection: record.id,
                    })
                "
            />
        </template>
    </EntityDetailsPage>
</template>
