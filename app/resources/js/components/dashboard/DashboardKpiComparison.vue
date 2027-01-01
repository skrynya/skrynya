<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{ created: number; previousCreated: number }>();
const delta = computed(() => props.created - props.previousCreated);
</script>

<template>
    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
        <span
            class="rounded-md bg-muted px-2 py-1 text-foreground tabular-nums"
            >{{ __('dashboard.new_records', { count: created }) }}</span
        >
        <span
            class="inline-flex items-center gap-1 text-muted-foreground"
            :title="__('dashboard.previous_period')"
        >
            <DynamicIcon
                :name="
                    delta > 0
                        ? 'trending-up'
                        : delta < 0
                          ? 'trending-down'
                          : 'minus'
                "
                class="size-3.5"
            />
            {{ delta > 0 ? '+' : '' }}{{ delta }}
        </span>
    </div>
</template>
