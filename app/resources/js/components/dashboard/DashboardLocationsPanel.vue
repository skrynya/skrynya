<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import { eventHref } from './dashboardPresentation';
import type { DashboardLocation } from '@/types/dashboard';
defineProps<{ locations: DashboardLocation[]; organizationId: number }>();
</script>
<template>
    <DashboardPanel
        :title="__('dashboard.location_directory')"
        icon="map-pin"
        :description="__('dashboard.location_directory_description')"
    >
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <Link
                v-for="location in locations"
                :key="location.id"
                :href="
                    eventHref('locations', organizationId, location.id) ?? '#'
                "
                class="min-w-0 rounded-lg border border-border p-3 hover:border-brand"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand"
                    >
                        <DynamicIcon
                            :name="location.icon || 'map-pin'"
                            class="size-5"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold break-words">
                            {{ location.name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ location.code }}
                        </p>
                    </div>
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :class="
                            location.active
                                ? 'bg-success'
                                : 'bg-muted-foreground'
                        "
                        :title="
                            __(
                                'dashboard.detail.' +
                                    (location.active ? 'active' : 'inactive'),
                            )
                        "
                    />
                </div>
                <div
                    class="mt-3 flex flex-wrap gap-2 text-xs text-muted-foreground"
                >
                    <span
                        v-for="row in location.counts"
                        :key="row.key"
                        class="rounded-md bg-muted px-2 py-1"
                        >{{ __('dashboard.detail.' + row.key) }}:
                        {{ row.count }}</span
                    >
                </div>
            </Link>
        </div>
    </DashboardPanel>
</template>
