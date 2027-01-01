<script setup lang="ts">
import { computed, ref } from 'vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { Button } from '@/components/ui/button';
import type { DashboardLocation } from '@/types/dashboard';

const props = defineProps<{ locations: DashboardLocation[] }>();
const selected = ref('rooms');
const keys = computed(() => [
    ...new Set(
        props.locations.flatMap((row) => row.counts.map((count) => count.key)),
    ),
]);
const key = computed(() =>
    keys.value.includes(selected.value) ? selected.value : keys.value[0],
);
const rows = computed(() =>
    props.locations
        .flatMap((location) => {
            const count = location.counts.find((row) => row.key === key.value);
            return count
                ? [{ id: location.id, name: location.name, count: count.count }]
                : [];
        })
        .sort((a, b) => b.count - a.count),
);
const max = computed(() => Math.max(1, ...rows.value.map((row) => row.count)));
</script>

<template>
    <DashboardPanel
        v-if="locations.length > 1 && keys.length"
        :title="__('dashboard.location_comparison')"
        icon="chart-bar"
        :description="__('dashboard.location_directory_description')"
    >
        <div
            class="mb-4 flex flex-wrap gap-1.5"
            role="group"
            :aria-label="__('dashboard.location_comparison')"
        >
            <Button
                v-for="option in keys"
                :key="option"
                size="sm"
                :variant="key === option ? 'default' : 'outline'"
                :aria-pressed="key === option"
                @click="selected = option"
                >{{ __('dashboard.detail.' + option) }}</Button
            >
        </div>
        <ul class="space-y-3">
            <li v-for="row in rows" :key="row.id">
                <div class="mb-1 flex justify-between gap-2 text-sm">
                    <span class="min-w-0 break-words">{{ row.name }}</span>
                    <strong class="shrink-0 tabular-nums">{{
                        row.count.toLocaleString()
                    }}</strong>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-brand/80"
                        :style="{ width: (row.count / max) * 100 + '%' }"
                    />
                </div>
            </li>
        </ul>
    </DashboardPanel>
</template>
