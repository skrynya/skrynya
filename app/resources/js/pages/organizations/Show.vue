<script setup lang="ts">
import { computed, ref, watchEffect } from 'vue';
import { setLayoutProps, usePage } from '@inertiajs/vue3';
import AccessPanel from '@/components/access/AccessPanel.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import { dashboard } from '@/routes';
import type { AccessPanelProps } from '@/types/access';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import OrganizationPrintPalette from '@/components/organizations/OrganizationPrintPalette.vue';
import type { StickerPaletteEditorData } from '@/components/stickers/stickerPalette';
import OrganizationOverview from '@/components/organizations/OrganizationOverview.vue';
import OrganizationProfileActions from '@/components/organizations/OrganizationProfileActions.vue';
import OrganizationModal from '@/components/organizations/OrganizationModal.vue';
import { useOrganizationSwitch } from '@/composables/useOrganizationSwitch';
import { index, show } from '@/routes/organizations';
import type { FormSchemas } from '@/types/form-schema';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type {
    OrganizationCopy,
    OrganizationDetail,
    OrganizationList,
    OrganizationLocation,
} from '@/types/organizations';

const props = defineProps<{
    organization: OrganizationDetail;
    printPalette: StickerPaletteEditorData;
    tab: 'overview' | 'members' | 'roles' | 'permissions';
    access: AccessPanelProps | null;
    accessCounts: AccessPanelProps['counts'];
    canManageAccess: boolean;
    canViewDirectory: boolean;
    locations: OrganizationList<OrganizationLocation> | null;
    canViewLocations: boolean;
    canEdit: boolean;
    copy: OrganizationCopy;
    iconCopy: IconPickerCopy;
    formSchemas: FormSchemas;
}>();
const page = usePage();
const editOpen = ref(false);
const { switching, switchTo } = useOrganizationSwitch();
const isMember = computed(
    () =>
        page.props.workspace?.organizations.some(
            ({ id }) => id === props.organization.id,
        ) ?? false,
);
const isActive = computed(
    () => page.props.workspace?.activeOrganizationId === props.organization.id,
);
const breadcrumbs = computed(() => [
    {
        title: props.canViewDirectory
            ? props.copy.title
            : __('access.back_dashboard'),
        href: props.canViewDirectory ? index() : dashboard(),
    },
    {
        title: props.organization.displayName,
        href: show(props.organization.id),
    },
]);
const navigation = computed(() =>
    [
        {
            key: 'overview',
            label: props.copy.overview,
            icon: 'building-2',
            count: undefined,
        },
        ...(props.canManageAccess
            ? [
                  {
                      key: 'members',
                      label: props.copy.users,
                      icon: 'users',
                      count: props.accessCounts.users,
                  },
                  {
                      key: 'roles',
                      label: props.copy.roles,
                      icon: 'shield-check',
                      count: props.accessCounts.roles,
                  },
                  {
                      key: 'permissions',
                      label: props.copy.permissions,
                      icon: 'key-round',
                      count: props.accessCounts.permissions,
                  },
              ]
            : []),
    ].map((entry) => ({
        ...entry,
        href: show.url(props.organization.id, {
            query: { tab: entry.key === 'overview' ? undefined : entry.key },
        }),
    })),
);
watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            ...(props.canViewDirectory
                ? [{ title: 'organizations', href: index() }]
                : [{ title: __('access.back_dashboard'), href: dashboard() }]),
            {
                title: props.organization.displayName,
                href: show(props.organization.id),
            },
        ],
    }),
);
const config = computed<EntityDetailsConfig>(() => ({
    title: props.organization.displayName,
    backLabel: props.canViewDirectory
        ? props.copy.back
        : __('access.back_dashboard'),
    backHref: props.canViewDirectory ? index() : dashboard(),
    wide: true,
    hero: {
        image: props.organization.logo,
        icon: props.organization.icon,
        fallback: 'building-2',
        avatarCover: false,
        breadcrumbs: breadcrumbs.value,
    },
    sections: {
        kind: 'custom',
        entries: props.canManageAccess ? navigation.value : [],
        active: props.tab,
        label: __('access.navigation'),
    },
}));
</script>

<template>
    <EntityDetailsPage :config="config">
        <template #header>
            <span
                v-if="isActive"
                class="inline-flex items-center gap-1.5 rounded-full bg-success/10 px-2.5 py-1 text-xs font-medium text-success-text"
                ><DynamicIcon name="check" class="size-3.5" />{{
                    copy.active
                }}</span
            >
            <span v-else-if="!isMember" class="text-xs text-muted-foreground">{{
                copy.not_member
            }}</span>
        </template>
        <template #actions v-if="canEdit || (isMember && !isActive)">
            <OrganizationProfileActions
                :copy="copy"
                :can-edit="canEdit"
                :is-member="isMember"
                :is-active="isActive"
                :switching="switching"
                @edit="editOpen = true"
                @select="switchTo(organization.id)"
            />
        </template>
        <template #section>
            <AccessPanel
                v-if="access"
                :key="organization.id + ':' + tab"
                v-bind="access"
                :index-url="show.url(organization.id)"
                :tab="tab"
                embedded
            />
            <div v-else class="space-y-6">
                <OrganizationOverview
                    :organization="organization"
                    :locations="locations"
                    :can-view-locations="canViewLocations"
                    :copy="copy"
                />
                <OrganizationPrintPalette
                    v-if="canEdit"
                    :key="organization.id"
                    :organization-id="organization.id"
                    :palette="printPalette"
                />
            </div>
        </template>
        <template #dialogs>
            <OrganizationModal
                v-if="canEdit"
                v-model:open="editOpen"
                :organization="organization"
                :copy="copy"
                :form-schemas="formSchemas"
                :icon-copy="iconCopy"
                detail
            />
        </template>
    </EntityDetailsPage>
</template>
