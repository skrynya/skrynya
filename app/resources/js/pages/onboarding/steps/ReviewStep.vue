<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { useOnboardingContext } from '../context';

const { reviewRows } = useOnboardingContext();
</script>

<template>
    <dl
        class="divide-y divide-border rounded-lg border border-border px-4 text-sm"
    >
        <div
            v-for="row in reviewRows"
            :key="row.key"
            class="flex justify-between gap-4 py-3"
        >
            <dt class="text-muted-foreground">{{ row.label }}</dt>
            <dd
                :class="[
                    (row.icon || row.image) && 'flex items-center gap-2',
                    !row.plain && 'font-medium',
                    row.breakAll && 'break-all',
                ]"
            >
                <img
                    v-if="row.image"
                    :src="row.image"
                    :alt="row.label"
                    class="size-8 rounded object-contain"
                />
                <DynamicIcon
                    v-else-if="row.icon"
                    :name="row.icon"
                    class="size-4"
                />
                {{ row.value }}
            </dd>
        </div>
    </dl>
</template>
