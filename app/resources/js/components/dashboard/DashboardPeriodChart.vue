<script setup lang="ts">
import { computed, ref } from 'vue';
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import DashboardPanel from './DashboardPanel.vue';
import {
    comparisonBuckets,
    comparisonScale,
    shortDate,
} from './dashboardCharts';
import type { DashboardKpi } from '@/types/dashboard';

const props = defineProps<{ kpis: DashboardKpi[] }>();
const selected = ref('items');
const metric = computed(
    () => props.kpis.find((row) => row.key === selected.value) ?? props.kpis[0],
);
const buckets = computed(() =>
    metric.value ? comparisonBuckets(metric.value) : [],
);
const scale = computed(() =>
    comparisonScale(
        buckets.value.flatMap((row) => [row.current, row.previous]),
    ),
);
const dateRange = (start: string, end: string) =>
    start === end ? start : start + ' – ' + end;
</script>

<template>
    <DashboardPanel
        v-if="metric"
        :title="__('dashboard.period_comparison')"
        icon="chart-column"
        :description="__('dashboard.comparison_description')"
    >
        <div
            class="mb-5 flex flex-wrap gap-1.5"
            role="group"
            :aria-label="__('dashboard.period_comparison')"
        >
            <Button
                v-for="row in kpis"
                :key="row.key"
                size="sm"
                :variant="metric.key === row.key ? 'default' : 'outline'"
                :aria-pressed="metric.key === row.key"
                @click="selected = row.key"
            >
                {{ __('dashboard.entity.' + row.key) }}
            </Button>
        </div>
        <div class="mb-4 flex flex-wrap gap-6">
            <div>
                <p
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <span class="size-2.5 rounded-sm bg-brand" />{{
                        __('dashboard.current_period')
                    }}
                </p>
                <strong class="text-2xl font-bold tabular-nums">{{
                    metric.created.toLocaleString()
                }}</strong>
            </div>
            <div>
                <p
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <span class="size-2.5 rounded-sm bg-chart-2" />{{
                        __('dashboard.prior_period')
                    }}
                </p>
                <strong class="text-2xl font-bold tabular-nums">{{
                    metric.previous_created.toLocaleString()
                }}</strong>
            </div>
        </div>
        <div class="flex gap-2">
            <div
                class="relative w-10 shrink-0 text-right text-xs text-muted-foreground tabular-nums"
            >
                <span
                    v-for="(tick, index) in scale.ticks"
                    :key="tick"
                    class="absolute right-0 -translate-y-1/2"
                    :style="{ top: index * 25 + '%' }"
                    >{{ tick.toLocaleString() }}</span
                >
            </div>
            <div class="relative h-44 min-w-0 flex-1 sm:h-56">
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 flex flex-col justify-between"
                >
                    <div
                        v-for="tick in scale.ticks"
                        :key="tick"
                        class="border-t border-border"
                    />
                </div>
                <div class="relative flex h-full gap-1 sm:gap-2">
                    <div
                        v-for="bucket in buckets"
                        :key="bucket.start"
                        class="flex min-w-0 flex-1 items-end gap-px sm:gap-1"
                        role="img"
                        :aria-label="
                            dateRange(bucket.start, bucket.end) +
                            ': ' +
                            bucket.current +
                            '; ' +
                            dateRange(
                                bucket.previousStart,
                                bucket.previousEnd,
                            ) +
                            ': ' +
                            bucket.previous
                        "
                        :title="
                            dateRange(bucket.start, bucket.end) +
                            ': ' +
                            bucket.current +
                            '\n' +
                            dateRange(
                                bucket.previousStart,
                                bucket.previousEnd,
                            ) +
                            ': ' +
                            bucket.previous
                        "
                    >
                        <div
                            class="w-1/2 rounded-t-sm bg-brand/90"
                            :style="{
                                height:
                                    (bucket.current / scale.maximum) * 100 +
                                    '%',
                            }"
                        />
                        <div
                            class="w-1/2 rounded-t-sm bg-chart-2/80"
                            :style="{
                                height:
                                    (bucket.previous / scale.maximum) * 100 +
                                    '%',
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>
        <div
            class="mt-2 ml-12 flex gap-1 text-center text-[10px] text-muted-foreground tabular-nums sm:gap-2 sm:text-xs"
        >
            <div
                v-for="(bucket, index) in buckets"
                :key="bucket.start"
                class="min-w-0 flex-1"
            >
                <span
                    :class="
                        index > 0 &&
                        index < buckets.length - 1 &&
                        index % 3 !== 0
                            ? 'hidden sm:inline'
                            : ''
                    "
                    >{{ shortDate(bucket.start) }}</span
                >
            </div>
        </div>
        <p
            v-if="metric.created === 0 && metric.previous_created === 0"
            class="mt-3 text-center text-xs text-muted-foreground"
        >
            {{ __('dashboard.no_period_activity') }}
        </p>
    </DashboardPanel>
</template>
