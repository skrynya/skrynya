<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import type { DashboardPoint } from '@/types/dashboard';
import { dailyBars } from './dashboardPresentation';

const props = defineProps<{ series: DashboardPoint[] }>();
const bars = computed(() => dailyBars(props.series));
</script>

<template>
    <svg
        viewBox="0 0 300 62"
        class="mt-3 h-16 w-full text-brand"
        role="img"
        :aria-label="__('dashboard.daily_created')"
    >
        <path d="M0 59H300" stroke="currentColor" opacity=".15" />
        <rect
            v-for="bar in bars"
            :key="bar.date"
            :x="bar.x"
            :y="bar.y"
            :width="bar.width"
            :height="bar.height"
            rx="1"
            fill="currentColor"
            opacity=".8"
        >
            <title>{{ bar.date }}: {{ bar.count }}</title>
        </rect>
    </svg>
    <p class="text-xs text-muted-foreground">
        {{ __('dashboard.daily_created') }}
    </p>
</template>
