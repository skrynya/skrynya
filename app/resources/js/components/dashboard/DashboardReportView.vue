<script setup lang="ts">
import DashboardKpiCard from './DashboardKpiCard.vue';
import DashboardOverview from './DashboardOverview.vue';
import DashboardDistributionCard from './DashboardDistributionCard.vue';
import DashboardLocationsPanel from './DashboardLocationsPanel.vue';
import DashboardActivityPanel from './DashboardActivityPanel.vue';
import DashboardAlertsPanel from './DashboardAlertsPanel.vue';
import DashboardStockPanel from './DashboardStockPanel.vue';
import DashboardPeriodChart from './DashboardPeriodChart.vue';
import DashboardStateCharts from './DashboardStateCharts.vue';
import DashboardLocationChart from './DashboardLocationChart.vue';
import type { DashboardReport } from '@/types/dashboard';
defineProps<{ report: DashboardReport; organizationId: number }>();
</script>
<template>
    <div class="space-y-5">
        <div
            v-if="report.kpis.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <DashboardKpiCard
                v-for="metric in report.kpis"
                :key="metric.key"
                :metric="metric"
                :organization-id="organizationId"
            />
        </div>
        <DashboardPeriodChart v-if="report.kpis.length" :kpis="report.kpis" />
        <DashboardStateCharts :report="report" />
        <DashboardOverview
            v-if="report.counts.length"
            :counts="report.counts"
            :organization-id="organizationId"
        />
        <DashboardStockPanel v-if="report.stock.length" :stock="report.stock" />
        <div
            v-if="report.distributions.length"
            class="grid items-start gap-4 lg:grid-cols-2"
        >
            <DashboardDistributionCard
                v-for="distribution in report.distributions"
                :key="distribution.key"
                :distribution="distribution"
            />
        </div>
        <DashboardLocationChart :locations="report.locations" />
        <DashboardLocationsPanel
            v-if="report.locations.length"
            :locations="report.locations"
            :organization-id="organizationId"
        />
        <div
            v-if="report.counts.length"
            class="grid items-start gap-4 lg:grid-cols-2"
        >
            <DashboardActivityPanel
                :events="report.recent_activity"
                :organization-id="organizationId"
            />
            <DashboardAlertsPanel
                :alerts="report.alerts"
                :organization-id="organizationId"
            />
        </div>
    </div>
</template>
