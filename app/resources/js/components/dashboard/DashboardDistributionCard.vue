<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { dashboardIcon } from './dashboardPresentation';
import type { DashboardDistribution } from '@/types/dashboard';
const props = defineProps<{ distribution: DashboardDistribution }>();
const maximum = computed(() =>
    Math.max(1, ...props.distribution.rows.map((row) => row.count)),
);
</script>
<template>
    <DashboardPanel
        :title="__('dashboard.entity.' + distribution.key)"
        :icon="dashboardIcon(distribution.key)"
        :description="__('dashboard.top_distribution')"
    >
        <p
            v-if="!distribution.rows.length"
            class="py-6 text-center text-sm text-muted-foreground"
        >
            {{ __('dashboard.empty') }}
        </p>
        <ul v-else class="space-y-3">
            <li v-for="row in distribution.rows" :key="row.id">
                <div class="mb-1 flex justify-between gap-2 text-sm">
                    <span class="min-w-0 break-words">{{ row.name }}</span
                    ><span class="shrink-0 font-semibold tabular-nums">{{
                        row.count.toLocaleString()
                    }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-brand/80"
                        :style="{
                            width: (row.count / maximum) * 100 + '%',
                            backgroundColor:
                                row.color && /^#[0-9a-f]{6}$/i.test(row.color)
                                    ? row.color
                                    : undefined,
                        }"
                    />
                </div>
            </li>
        </ul>
    </DashboardPanel>
</template>
