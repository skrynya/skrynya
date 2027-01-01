<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { dashboardIcon, eventHref } from './dashboardPresentation';
import type { DashboardEvent } from '@/types/dashboard';
defineProps<{ events: DashboardEvent[]; organizationId: number }>();
</script>
<template>
    <DashboardPanel
        :title="__('dashboard.recent_activity')"
        icon="rotate-ccw-clock"
        :description="__('dashboard.activity_description')"
    >
        <p
            v-if="!events.length"
            class="py-6 text-center text-sm text-muted-foreground"
        >
            {{ __('dashboard.empty') }}
        </p>
        <ul v-else class="divide-y divide-border">
            <li
                v-for="event in events"
                :key="event.entity + ':' + event.id"
                class="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-brand"
                    ><DynamicIcon
                        :name="dashboardIcon(event.entity)"
                        class="size-4"
                /></span>
                <div class="min-w-0 flex-1">
                    <Link
                        :href="
                            eventHref(event.entity, organizationId, event.id) ??
                            '#'
                        "
                        class="block text-sm font-medium break-words hover:text-brand"
                        >{{ event.name }}</Link
                    >
                    <p class="text-xs text-muted-foreground">
                        {{ __('dashboard.entity.' + event.entity) }} ·
                        {{ __('dashboard.action.' + event.action) }}
                    </p>
                </div>
                <time
                    :datetime="event.timestamp"
                    class="shrink-0 text-right text-xs whitespace-nowrap text-muted-foreground"
                    >{{
                        new Date(event.timestamp).toLocaleDateString(
                            undefined,
                            { month: 'short', day: 'numeric' },
                        )
                    }}<br />{{
                        new Date(event.timestamp).toLocaleTimeString(
                            undefined,
                            { hour: '2-digit', minute: '2-digit' },
                        )
                    }}</time
                >
            </li>
        </ul>
    </DashboardPanel>
</template>
