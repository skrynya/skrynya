<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { show } from '@/routes/organizations';
import { dashboard } from '@/routes';
import OrganizationAvatar from '@/components/workspace/OrganizationAvatar.vue';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import DashboardReportView from '@/components/dashboard/DashboardReportView.vue';
import DashboardPeriodControl from '@/components/dashboard/DashboardPeriodControl.vue';
import type { DashboardPeriodQuery } from '@/components/dashboard/dashboardPeriodControl';
import { __ } from '@/composables/useTranslation';
import type { DashboardReport } from '@/types/dashboard';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] },
});
const props = defineProps<{ report: DashboardReport | null }>();
const page = usePage();
const workspace = computed(() => page.props.workspace);
const organization = computed(() =>
    workspace.value?.organizations.find(
        ({ id }) => id === workspace.value?.activeOrganizationId,
    ),
);
const location = computed(() =>
    workspace.value?.locations.find(
        ({ id }) => id === props.report?.location_id,
    ),
);
function changePeriod(query: DashboardPeriodQuery) {
    router.get(dashboard.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>
<template>
    <template v-if="workspace">
        <Head :title="workspace.copy.dashboard_title" />
        <DirectoryLayout
            :title="workspace.copy.dashboard_title"
            :description="__('dashboard.description')"
        >
            <template v-if="report" #actions>
                <DashboardPeriodControl
                    :report="report"
                    @change="changePeriod"
                />
            </template>
            <div
                class="mb-5 flex items-center gap-4 rounded-xl border border-border bg-card p-4 shadow-xs"
            >
                <OrganizationAvatar :organization="organization" />
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-lg font-semibold">
                        <Link
                            v-if="
                                organization &&
                                workspace.canViewActiveOrganization
                            "
                            :href="show(organization.id)"
                            class="hover:text-brand"
                            >{{ organization.name }}</Link
                        >
                        <template v-else>{{
                            organization?.name ?? workspace.copy.no_organization
                        }}</template>
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{
                            organization
                                ? (location?.name ??
                                  workspace.copy.all_locations)
                                : workspace.copy.dashboard_description
                        }}
                    </p>
                </div>
                <span
                    v-if="report"
                    class="hidden shrink-0 text-xs text-muted-foreground sm:inline"
                    >{{ report.start_date }} – {{ report.end_date }}</span
                >
            </div>
            <DashboardReportView
                v-if="report && organization && report.counts.length"
                :report="report"
                :organization-id="organization.id"
            />
            <p
                v-else-if="report && organization"
                class="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground"
            >
                {{ __('dashboard.no_visible_data') }}
            </p>
        </DirectoryLayout>
    </template>
</template>
