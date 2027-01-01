<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DashboardPanel from './DashboardPanel.vue';
import type { DashboardReport } from '@/types/dashboard';
defineProps<{ stock: DashboardReport['stock'] }>();
</script>
<template>
    <DashboardPanel
        :title="__('dashboard.stock')"
        icon="package"
        :description="__('dashboard.stock_description')"
    >
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <div
                v-for="row in stock"
                :key="row.unit_id ?? 'none'"
                class="rounded-lg border border-border px-3 py-2"
            >
                <p class="text-lg font-semibold tabular-nums">
                    {{
                        Number(row.quantity).toLocaleString(undefined, {
                            maximumFractionDigits: 4,
                        })
                    }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ row.unit ?? __('dashboard.no_unit') }}
                </p>
            </div>
        </div>
    </DashboardPanel>
</template>
