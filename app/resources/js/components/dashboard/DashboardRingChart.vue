<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { donutSegments, type StateChart } from './dashboardCharts';

const props = defineProps<{ chart: StateChart }>();
const total = computed(() =>
    props.chart.slices.reduce((sum, row) => sum + row.count, 0),
);
const segments = computed(() => donutSegments(props.chart.slices));
</script>

<template>
    <DashboardPanel
        :title="__('dashboard.chart.' + chart.key)"
        icon="chart-pie"
    >
        <div class="flex flex-wrap items-center justify-center gap-4">
            <div class="relative size-36 shrink-0">
                <svg viewBox="0 0 120 120" class="size-full" aria-hidden="true">
                    <circle
                        cx="60"
                        cy="60"
                        r="48"
                        fill="none"
                        stroke="var(--muted)"
                        stroke-width="14"
                    />
                    <circle
                        v-for="segment in segments.filter(
                            (row) => row.percentage > 0,
                        )"
                        :key="segment.key"
                        cx="60"
                        cy="60"
                        r="48"
                        pathLength="100"
                        fill="none"
                        :stroke="segment.color"
                        stroke-width="14"
                        :stroke-dasharray="
                            segment.percentage +
                            ' ' +
                            (100 - segment.percentage)
                        "
                        :stroke-dashoffset="-segment.offset"
                        transform="rotate(-90 60 60)"
                    />
                </svg>
                <div
                    class="absolute inset-0 flex flex-col items-center justify-center text-center"
                >
                    <strong
                        class="max-w-[70%] text-xl font-bold break-all tabular-nums"
                        >{{ total.toLocaleString() }}</strong
                    >
                    <span class="text-xs text-muted-foreground">{{
                        __('dashboard.records')
                    }}</span>
                </div>
            </div>
            <ul class="min-w-[9rem] flex-1 space-y-2 text-sm">
                <li
                    v-for="segment in segments"
                    :key="segment.key"
                    class="flex items-center gap-2"
                >
                    <span
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: segment.color }"
                    />
                    <span
                        class="min-w-0 flex-1 break-words text-muted-foreground"
                        >{{ __('dashboard.detail.' + segment.key) }}</span
                    >
                    <strong class="shrink-0 tabular-nums">{{
                        segment.count.toLocaleString()
                    }}</strong>
                    <span
                        class="w-10 shrink-0 text-right text-xs text-muted-foreground tabular-nums"
                        >{{ Math.round(segment.percentage) }}%</span
                    >
                </li>
            </ul>
        </div>
    </DashboardPanel>
</template>
