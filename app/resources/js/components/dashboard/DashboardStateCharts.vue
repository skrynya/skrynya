<script setup lang="ts">
import { computed } from 'vue';
import DashboardRingChart from './DashboardRingChart.vue';
import { stateCharts } from './dashboardCharts';
import type { DashboardReport } from '@/types/dashboard';

const props = defineProps<{ report: DashboardReport }>();
const charts = computed(() => stateCharts(props.report));
</script>

<template>
    <div v-if="charts.length" class="grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
        <DashboardRingChart
            v-for="chart in charts"
            :key="chart.key"
            :chart="chart"
        />
    </div>
</template>
