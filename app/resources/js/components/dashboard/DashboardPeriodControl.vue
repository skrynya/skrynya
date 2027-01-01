<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { DashboardReport } from '@/types/dashboard';
import {
    customRangeDays,
    MAX_CUSTOM_DAYS,
    type DashboardPeriodQuery,
} from './dashboardPeriodControl';

const props = defineProps<{ report: DashboardReport }>();
const emit = defineEmits<{ change: [query: DashboardPeriodQuery] }>();
const page = usePage();
const custom = ref(props.report.custom_period);
const start = ref(props.report.start_date);
const end = ref(props.report.end_date);
const days = computed(() => customRangeDays(start.value, end.value));
const valid = computed(
    () =>
        Number.isFinite(days.value) &&
        days.value > 0 &&
        days.value <= MAX_CUSTOM_DAYS,
);
const error = computed(
    () => page.props.errors?.start_date ?? page.props.errors?.end_date,
);
watch(
    [
        () => props.report.custom_period,
        () => props.report.start_date,
        () => props.report.end_date,
    ],
    ([isCustom, startDate, endDate]) => {
        custom.value = isCustom;
        start.value = startDate;
        end.value = endDate;
    },
);
function preset(value: number) {
    custom.value = false;
    emit('change', { days: value });
}
function apply() {
    if (valid.value)
        emit('change', { start_date: start.value, end_date: end.value });
}
</script>

<template>
    <div class="flex max-w-full flex-col gap-2">
        <div
            class="flex flex-wrap items-center gap-1 rounded-lg border border-border bg-muted/40 p-1"
            role="group"
            :aria-label="__('dashboard.period')"
        >
            <Button
                v-for="value in [7, 30, 90]"
                :key="value"
                size="sm"
                :variant="
                    !custom && report.days === value ? 'default' : 'ghost'
                "
                :aria-pressed="!custom && report.days === value"
                @click="preset(value)"
                >{{ __('dashboard.days', { count: value }) }}</Button
            >
            <Button
                size="sm"
                :variant="custom ? 'default' : 'ghost'"
                :aria-pressed="custom"
                @click="custom = true"
                >{{ __('dashboard.custom_period') }}</Button
            >
        </div>
        <form
            v-if="custom"
            class="flex flex-wrap items-end gap-2 rounded-lg border border-border bg-card p-3"
            @submit.prevent="apply"
        >
            <label
                class="min-w-32 flex-1 space-y-1 text-xs text-muted-foreground"
            >
                <span>{{ __('dashboard.start_date') }}</span>
                <Input
                    type="date"
                    required
                    :model-value="start"
                    :max="end || undefined"
                    @update:model-value="start = String($event)"
                />
            </label>
            <label
                class="min-w-32 flex-1 space-y-1 text-xs text-muted-foreground"
            >
                <span>{{ __('dashboard.end_date') }}</span>
                <Input
                    type="date"
                    required
                    :model-value="end"
                    :min="start || undefined"
                    @update:model-value="end = String($event)"
                />
            </label>
            <Button type="submit" :disabled="!valid">{{
                __('dashboard.apply_period')
            }}</Button>
            <p
                v-if="error || !valid"
                class="w-full text-xs text-error-text"
                role="alert"
            >
                {{
                    error ||
                    __('dashboard.custom_range_limit', {
                        count: MAX_CUSTOM_DAYS,
                    })
                }}
            </p>
        </form>
    </div>
</template>
