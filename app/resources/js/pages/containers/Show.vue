<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import EntityDetailActions from '@/components/directory/EntityDetailActions.vue';
import ContainerDetails from '@/components/containers/ContainerDetails.vue';
import ContainerModal from '@/components/containers/ContainerModal.vue';
import { containerDetailNavigation } from '@/components/containers/containerDetailSections';
import FormDialog from '@/components/forms/FormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { organization, removeContent } from '@/routes/containers';
import { organization as items } from '@/routes/items';
import type {
    ContainerDetailProps,
    ContainerContentRow,
} from '@/types/containers';
import type { EntityDetailsConfig } from '@/types/entity-pages';

const props = defineProps<ContainerDetailProps>();
const navigation = computed(() => containerDetailNavigation(props, __));
const open = ref(false);
const removing = ref(false);
const busy = ref(false);
const error = ref('');
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.name,
    backLabel: __('container.title'),
    backHref: organization.url(props.organization.id),
    wide: true,
    hero: {
        active: props.record.isActive,
        image: props.record.image,
        cover: props.record.imageHeader,
        icon: props.record.icon,
        color: props.record.color,
        colorMode: 'icon',
        fallback: 'box',
    },
    actions: { canEdit: props.canEdit, canDelete: props.canDelete },
    sections: {
        kind: 'custom',
        layout: 'sidebar',
        entries: navigation.value.entries,
        active: props.activeSection,
        label: __('container.sections'),
    },
}));
function modal(remove = false) {
    removing.value = remove;
    open.value = true;
}

const pending = ref<ContainerContentRow | null>(null);
const unplaceOpen = ref(false);
function confirmUnplace(row: ContainerContentRow) {
    if (!row.canRemove || busy.value) return;
    pending.value = row;
    error.value = '';
    unplaceOpen.value = true;
}
function unplace() {
    const row = pending.value;
    if (!row || !row.canRemove || busy.value) return;
    busy.value = true;
    error.value = '';
    router.delete(
        removeContent.url({
            organization: props.organization.id,
            container: props.record.id,
            placement: row.placementId,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                unplaceOpen.value = false;
                pending.value = null;
            },
            onFinish: () => {
                busy.value = false;
            },
            onError: (errors) => {
                error.value = Object.values(errors).join(' ');
            },
        },
    );
}
watch(
    () => [props.organization.id, props.record.id],
    () => {
        open.value = false;
        unplaceOpen.value = false;
        pending.value = null;
        error.value = '';
    },
);
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: props.organization.id,
            record: { type: 'container', id: props.record.id },
        }"
        @edit="modal()"
        @remove="modal(true)"
    >
        <template #actions>
            <EntityDetailActions
                :can-edit="canEdit"
                :can-delete="canDelete"
                :links="navigation.actions"
                @edit="modal()"
                @remove="modal(true)"
            />
        </template>
        <template #section="{ active }">
            <ContainerDetails
                :record="record"
                :contents="contents"
                :children="children"
                :all-contents="allContents"
                :visualization="visualization"
                :can-edit="canEdit"
                :organization="props.organization"
                :active="active"
                :add-href="
                    canAddContents
                        ? items.url(props.organization.id)
                        : undefined
                "
                :busy="busy"
                @remove="confirmUnplace"
            />
        </template>
        <template #dialogs>
            <ContainerModal
                v-model:open="open"
                :context="props"
                :row="record"
                :removing="removing"
            />
            <FormDialog
                v-model:open="unplaceOpen"
                :title="__('container.remove_placement')"
                :description="pending?.name ?? ''"
                icon="log-out"
                action-icon="log-out"
                :cancel-label="__('access.cancel')"
                :submit-label="__('container.remove_placement')"
                :busy="busy"
                :submit-disabled="!pending"
                destructive
                @submit="unplace"
            >
                <p class="text-sm text-muted-foreground">
                    {{ __('container.remove_placement_notice') }}
                </p>
                <p v-if="pending?.serialNumber" class="text-sm font-medium">
                    {{ __('container.serial_number') }}:
                    {{ pending.serialNumber }}
                </p>
                <p v-if="pending?.bundleInstanceId" class="text-sm font-medium">
                    {{ __('container.bundle_instance') }} #{{
                        pending.bundleInstanceId
                    }}
                </p>
                <p v-if="error" role="alert" class="text-sm text-error-text">
                    {{ error }}
                </p>
            </FormDialog>
        </template>
    </EntityDetailsPage>
</template>
