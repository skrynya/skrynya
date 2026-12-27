<script setup lang="ts">
import SystemInfoIcon from './SystemInfoIcon.vue';
import SystemInfoStatus from './SystemInfoStatus.vue';
import type { SystemInfoMetric } from '@/types/system-info';

defineProps<{ metric: SystemInfoMetric }>();
</script>

<template>
    <article
        class="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
    >
        <div
            class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
        >
            <SystemInfoIcon :name="metric.icon" />
            <span class="min-w-0 break-words">{{ metric.title }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <strong
                class="min-w-0 text-xl font-semibold break-words tabular-nums"
                >{{ metric.value }}</strong
            >
            <SystemInfoStatus
                v-if="metric.status?.tone"
                :value="metric.status.value"
                :tone="metric.status.tone"
            />
        </div>
        <p class="text-xs break-words text-muted-foreground">
            {{ metric.detail }}
        </p>
        <div
            v-if="metric.progress !== null"
            role="progressbar"
            :aria-label="metric.title"
            :aria-valuenow="metric.progress"
            aria-valuemin="0"
            aria-valuemax="100"
            class="h-2 overflow-hidden rounded-full bg-muted"
        >
            <div
                class="h-full rounded-full"
                :class="metric.progress >= 90 ? 'bg-warning' : 'bg-primary'"
                :style="{ width: `${metric.progress}%` }"
            />
        </div>
    </article>
</template>
