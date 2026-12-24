<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';

import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: 'sun', label: 'appearance.light' },
    { value: 'dark', Icon: 'moon', label: 'appearance.dark' },
    { value: 'system', Icon: 'monitor', label: 'appearance.system' },
] as const;
</script>

<template>
    <div
        class="inline-flex w-full gap-1 rounded-lg bg-neutral-100 p-1 sm:w-auto dark:bg-neutral-800"
    >
        <Button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            @click="updateAppearance(value)"
            type="button"
            variant="filter"
            size="filter"
            class="flex-1 gap-0 px-3.5 sm:flex-none"
            :aria-pressed="appearance === value"
        >
            <DynamicIcon :name="Icon" class="-ml-1 h-4 w-4" />
            <span class="ml-1.5 text-sm">{{ __(label) }}</span>
        </Button>
    </div>
</template>
