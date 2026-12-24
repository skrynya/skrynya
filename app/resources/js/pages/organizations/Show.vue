<script setup lang="ts">
import { computed, ref, watchEffect } from 'vue';
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import AccessPanel from '@/components/access/AccessPanel.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { dashboard } from '@/routes';
import type { AccessPanelProps } from '@/types/access';
import EntityDetailLayout from '@/components/directory/EntityDetailLayout.vue';
import DetailListSection from '@/components/directory/DetailListSection.vue';
import DetailListRow from '@/components/directory/DetailListRow.vue';
import OrganizationProfileCard from '@/components/organizations/OrganizationProfileCard.vue';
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
</script>

<template>
    <Head :title="organization.displayName" />
    <EntityDetailLayout
        wide
        :title="organization.displayName"
        :back-label="canViewDirectory ? copy.back : __('access.back_dashboard')"
        :back-href="canViewDirectory ? index() : dashboard()"
    >
        <template #sidebar>
            <OrganizationProfileCard
                :organization="organization"
                :locations-count="locations?.total ?? null"
                :copy="copy"
                :can-edit="canEdit"
                :is-member="isMember"
                :is-active="isActive"
                :switching="switching"
                @edit="editOpen = true"
                @select="switchTo"
            />
        </template>
        <nav
            v-if="canManageAccess"
            class="-mb-3 flex flex-wrap gap-2 border-b border-gray-200 pb-3 dark:border-gray-700"
            :aria-label="__('access.navigation')"
        >
            <Button
                v-for="entry in [
                    {
                        key: 'overview',
                        label: copy.overview,
                        icon: 'building-2',
                        count: undefined,
                    },
                    {
                        key: 'members',
                        label: copy.users,
                        icon: 'users',
                        count: accessCounts?.users,
                    },
                    {
                        key: 'roles',
                        label: copy.roles,
                        icon: 'shield-check',
                        count: accessCounts?.roles,
                    },
                    {
                        key: 'permissions',
                        label: copy.permissions,
                        icon: 'key-round',
                        count: accessCounts?.permissions,
                    },
                ]"
                :key="entry.key"
                as-child
                :variant="entry.key === tab ? 'default' : 'outline'"
            >
                <Link
                    :href="
                        show(organization.id, {
                            query: {
                                tab:
                                    entry.key === 'overview'
                                        ? undefined
                                        : entry.key,
                            },
                        })
                    "
                    :aria-current="entry.key === tab ? 'page' : undefined"
                >
                    <DynamicIcon :name="entry.icon" class="size-4" />{{
                        entry.label
                    }}
                    <Badge
                        v-if="entry.count !== undefined"
                        :variant="entry.key === tab ? 'outline' : 'secondary'"
                        :class="
                            entry.key === tab
                                ? 'border-current text-current'
                                : ''
                        "
                        class="rounded-full px-2 text-xs tabular-nums"
                        >{{ entry.count }}</Badge
                    >
                </Link>
            </Button>
        </nav>
        <AccessPanel
            v-if="access"
            :key="organization.id + ':' + tab"
            v-bind="access"
            :index-url="show.url(organization.id)"
            :tab="tab"
        />
        <template v-else>
            <section>
                <h2
                    class="mb-2 text-xl font-bold text-gray-800 dark:text-gray-100"
                >
                    {{ copy.overview }}
                </h2>
                <p
                    class="text-sm leading-relaxed break-words whitespace-pre-wrap text-gray-600 dark:text-gray-400"
                >
                    {{ organization.displayDescription || copy.no_description }}
                </p>
            </section>
            <DetailListSection
                :title="copy.locations"
                icon="map-pin"
                :count="locations?.total"
                :empty="!locations?.data.length"
                :empty-label="
                    canViewLocations
                        ? copy.locations_empty
                        : copy.locations_forbidden
                "
                :page="locations ?? undefined"
                :previous="copy.previous"
                :next="copy.next"
                :page-label="copy.page"
            >
                <DetailListRow
                    v-for="location in locations?.data ?? []"
                    :key="location.id"
                    :title="location.name"
                    :icon="location.icon || 'map-pin'"
                    :subtitle="location.code + ' · ' + copy[location.type]"
                >
                    <span class="text-xs text-gray-500 dark:text-gray-400"
                        >{{ copy.floors }}: {{ location.floorsCount }}</span
                    >
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            location.isActive
                                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                        "
                        >{{
                            location.isActive ? copy.enabled : copy.disabled
                        }}</span
                    >
                </DetailListRow>
            </DetailListSection>
        </template>
    </EntityDetailLayout>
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
