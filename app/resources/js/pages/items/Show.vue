<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import ItemModal from '@/components/items/ItemModal.vue';
import ItemDetails from '@/components/items/ItemDetails.vue';
import { itemDetailNavigation } from '@/components/items/itemDetailSections';
import { additionalInformationSchema } from '@/components/items/itemAdditionalInformation';
import { manualAttributeCandidates } from '@/components/items/itemManualAttributes';
import ItemManualAttributeDialog from '@/components/items/ItemManualAttributeDialog.vue';
import EntityDetailActions from '@/components/directory/EntityDetailActions.vue';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/items';
import type { ItemDetailProps } from '@/types/items';
import type { EntityDetailsConfig } from '@/types/entity-pages';
const props = defineProps<ItemDetailProps>();
const page = usePage();
const navigation = computed(() => itemDetailNavigation(props, __, page.url));
const open = ref(false);
const removing = ref(false);
const addingInformation = ref(false);
const manualOpen = ref(false);
const manualCandidates = computed(() =>
    props.canEdit
        ? manualAttributeCandidates(
              props.manualAttributeFields ?? [],
              props.record,
          )
        : [],
);
const canAddInformation = computed(
    () =>
        props.canEdit &&
        !!additionalInformationSchema(
            props.formSchemas.edit,
            props.record.edit,
        ),
);
function show(remove = false, information = false) {
    removing.value = remove;
    addingInformation.value = information;
    open.value = true;
}
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.name,
    backLabel: __('item.title'),
    backHref: organization.url(props.organization.id),
    wide: true,
    hero: {
        cover: props.record.imageHeader,
        image: props.record.image,
        icon: props.record.icon,
        fallback: 'package',
        avatarCover: true,
    },
    actions: { canEdit: props.canEdit, canDelete: props.canDelete },
    sections: {
        kind: 'custom',
        layout: 'sidebar',
        entries: navigation.value.entries,
        active: navigation.value.active,
        label: __('item.sections'),
    },
}));
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: props.organization.id,
            record: { type: 'item', id: props.record.id },
        }"
        @edit="show()"
        @remove="show(true)"
    >
        <template #actions>
            <EntityDetailActions
                :can-edit="canEdit"
                :can-delete="canDelete"
                :links="navigation.actions"
                @edit="show()"
                @remove="show(true)"
            />
        </template>
        <template #section="{ active }"
            ><ItemDetails
                v-bind="props"
                :active="active"
                :can-add-information="canAddInformation"
                :can-add-attribute="manualCandidates.length > 0"
                @add-attribute="manualOpen = true"
                @add-information="show(false, true)"
        /></template>
        <template #dialogs>
            <ItemManualAttributeDialog
                v-model:open="manualOpen"
                :fields="manualCandidates"
                :organization-id="props.organization.id"
                :item-id="record.id"
                :item-name="record.name" />
            <ItemModal
                v-model:open="open"
                :context="props"
                :row="record"
                :removing="removing"
                :adding-information="addingInformation"
        /></template>
    </EntityDetailsPage>
</template>
