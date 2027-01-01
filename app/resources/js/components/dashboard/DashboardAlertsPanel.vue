<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { alertHref } from './dashboardPresentation';
import type { DashboardAlert } from '@/types/dashboard';
defineProps<{ alerts: DashboardAlert[]; organizationId: number }>();
</script>
<template>
    <DashboardPanel :title="__('dashboard.alerts')" icon="bell">
        <div
            v-if="!alerts.length"
            class="flex items-center gap-3 rounded-lg bg-muted/40 p-4 text-sm text-muted-foreground"
        >
            <DynamicIcon
                name="check-circle"
                class="size-5 shrink-0 text-success-text"
            />{{ __('dashboard.no_alerts') }}
        </div>
        <div v-else class="space-y-2">
            <Link
                v-for="alert in alerts"
                :key="alert.key"
                :href="
                    alertHref(alert.key, alert.entity, organizationId) ?? '#'
                "
                class="flex items-center gap-3 rounded-lg border border-border p-3 hover:border-brand"
            >
                <DynamicIcon
                    :name="
                        alert.severity === 'warning' ? 'triangle-alert' : 'info'
                    "
                    :class="
                        alert.severity === 'warning'
                            ? 'text-warning-text'
                            : 'text-brand'
                    "
                    class="size-5 shrink-0"
                />
                <span class="min-w-0 flex-1 text-sm">{{
                    __('dashboard.alert.' + alert.key)
                }}</span>
                <span
                    class="rounded-full bg-muted px-2 py-1 text-xs font-semibold tabular-nums"
                    >{{ alert.count }}</span
                >
                <DynamicIcon
                    name="chevron-right"
                    class="size-4 shrink-0 text-muted-foreground"
                />
            </Link>
        </div>
    </DashboardPanel>
</template>
