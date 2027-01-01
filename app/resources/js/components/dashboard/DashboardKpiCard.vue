<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { DashboardKpi } from '@/types/dashboard';
import { dashboardIcon, directoryHref } from './dashboardPresentation';
import DashboardKpiComparison from './DashboardKpiComparison.vue';
import DashboardDailyChart from './DashboardDailyChart.vue';
const props = defineProps<{ metric: DashboardKpi; organizationId: number }>();
const href = computed(() =>
    directoryHref(props.metric.key, props.organizationId),
);
</script>
<template>
    <article
        class="flex min-w-0 flex-col rounded-xl border border-border bg-card p-4 shadow-xs sm:p-5"
    >
        <div class="flex items-center justify-between gap-2">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand"
            >
                <DynamicIcon :name="dashboardIcon(metric.key)" class="size-5" />
            </div>
            <Link
                v-if="href"
                :href="href"
                class="text-muted-foreground hover:text-brand"
                :aria-label="__('dashboard.open_directory')"
            >
                <DynamicIcon name="arrow-up-right" class="size-4" />
            </Link>
        </div>
        <h2 class="mt-3 text-sm font-medium text-muted-foreground">
            {{ __('dashboard.entity.' + metric.key) }}
        </h2>
        <p class="mt-1 text-3xl font-bold text-foreground tabular-nums">
            {{ metric.count.toLocaleString() }}
        </p>
        <DashboardKpiComparison
            :created="metric.created"
            :previous-created="metric.previous_created"
        />
        <DashboardDailyChart :series="metric.series" />
        <div
            v-if="metric.key === 'equipments' && metric.details.length"
            class="mt-3 flex flex-wrap gap-x-3 gap-y-1 border-t border-border pt-3 text-xs"
        >
            <span
                v-for="detail in metric.details"
                :key="detail.key"
                class="text-muted-foreground"
                >{{ __('dashboard.detail.' + detail.key) }}:
                <strong class="font-semibold text-foreground">{{
                    detail.count
                }}</strong></span
            >
        </div>
    </article>
</template>
