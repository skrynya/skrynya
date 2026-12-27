<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';

const props = defineProps<{
    name: string;
    darkName?: string | null;
    compact?: boolean;
}>();
const brand = computed(
    () =>
        props.name.startsWith('logos:') ||
        props.name.startsWith('selfhst:') ||
        props.name.startsWith('bxl:'),
);
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-lg"
        :class="[
            compact ? 'size-5' : 'size-8',
            brand ? 'bg-transparent text-brand' : 'bg-brand-tint/10 text-brand',
        ]"
    >
        <DynamicIcon
            :name="name"
            :class="[
                compact ? 'size-4' : brand ? 'size-6' : 'size-4',
                darkName ? 'dark:hidden' : '',
            ]"
        />
        <DynamicIcon
            v-if="darkName"
            :name="darkName"
            :class="[compact ? 'size-4' : 'size-6', 'hidden dark:block']"
        />
    </span>
</template>
