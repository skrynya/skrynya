<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import SystemInfoMetricCard from '@/components/system-info/SystemInfoMetricCard.vue';
import SystemInfoSectionCard from '@/components/system-info/SystemInfoSectionCard.vue';
import type { SystemInfoSnapshot } from '@/types/system-info';
import { __, getCurrentLocale } from '@/composables/useTranslation';
import { index } from '@/routes/system-info';

defineProps<{ system: SystemInfoSnapshot }>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'system_info', href: index() }] },
});

const refreshing = ref(false);

function refresh() {
    router.reload({
        only: ['system'],
        onStart: () => {
            refreshing.value = true;
        },
        onFinish: () => {
            refreshing.value = false;
        },
    });
}

function formattedDate(date: string) {
    return new Intl.DateTimeFormat(getCurrentLocale(), {
        dateStyle: 'medium',
        timeStyle: 'medium',
    }).format(new Date(date));
}
</script>

<template>
    <Head :title="__('system_info.title')" />
    <DirectoryLayout
        :title="__('system_info.title')"
        :description="__('system_info.description')"
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-xs text-muted-foreground">
                    {{ __('system_info.checked_at') }}:
                    <time :datetime="system.checkedAt">{{
                        formattedDate(system.checkedAt)
                    }}</time>
                </p>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="refreshing"
                    @click="refresh"
                >
                    <Spinner v-if="refreshing" class="size-4" />
                    <DynamicIcon v-else name="refresh-cw" class="size-4" />
                    {{ __('system_info.refresh') }}
                </Button>
            </div>
        </template>
        <div class="@container min-w-0 space-y-5">
            <div
                class="grid grid-cols-1 gap-3 @min-[27rem]:grid-cols-2 @min-[64rem]:grid-cols-4"
            >
                <SystemInfoMetricCard
                    v-for="metric in system.metrics"
                    :key="metric.key"
                    :metric="metric"
                />
            </div>
            <p
                class="flex items-start gap-2 rounded-lg border border-border bg-muted/30 p-3 text-xs text-muted-foreground"
            >
                <DynamicIcon
                    name="info"
                    class="mt-0.5 size-4 shrink-0 text-brand"
                />{{ __('system_info.runtime_note') }}
            </p>
            <div
                class="grid grid-cols-1 items-start gap-4 @min-[48rem]:grid-cols-2 @min-[76rem]:grid-cols-3"
            >
                <SystemInfoSectionCard
                    v-for="section in system.sections"
                    :key="section.key"
                    :section="section"
                />
            </div>
        </div>
    </DirectoryLayout>
</template>
