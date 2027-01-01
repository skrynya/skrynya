<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { dashboardIcon, directoryHref } from './dashboardPresentation';
import type { DashboardCount } from '@/types/dashboard';
defineProps<{ counts: DashboardCount[]; organizationId: number }>();
</script>
<template>
    <DashboardPanel :title="__('dashboard.overview')" icon="layout-grid">
        <div
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6"
        >
            <component
                :is="directoryHref(row.key, organizationId) ? Link : 'div'"
                v-for="row in counts"
                :key="row.key"
                :href="directoryHref(row.key, organizationId) ?? undefined"
                class="group flex min-w-0 items-center gap-3 rounded-lg border border-border bg-muted/20 p-3"
            >
                <DynamicIcon
                    :name="dashboardIcon(row.key)"
                    class="size-5 shrink-0 text-brand"
                />
                <div class="min-w-0">
                    <p class="text-lg font-semibold tabular-nums">
                        {{ row.count.toLocaleString() }}
                    </p>
                    <p
                        class="text-xs break-words text-muted-foreground group-hover:text-brand"
                    >
                        {{ __('dashboard.entity.' + row.key) }}
                    </p>
                </div>
            </component>
        </div>
    </DashboardPanel>
</template>
