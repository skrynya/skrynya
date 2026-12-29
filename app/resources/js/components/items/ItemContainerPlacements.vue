<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { ItemDetailProps } from '@/types/items';

withDefaults(
    defineProps<{
        containers: NonNullable<ItemDetailProps['equipmentPlacements']>;
        titleKey?: string;
        icon?: string;
    }>(),
    { titleKey: 'container.title', icon: 'box' },
);
</script>
<template>
    <section>
        <h2 class="mb-3 font-semibold">{{ __(titleKey) }}</h2>
        <div
            v-for="container in containers"
            :key="container.placementId"
            class="flex items-center justify-between gap-3 border-b border-border py-3 last:border-0"
        >
            <Link
                :href="container.href"
                class="flex min-w-0 items-center gap-2 font-medium hover:text-brand"
                ><DynamicIcon
                    :name="icon"
                    class="size-4 shrink-0 text-brand"
                />{{ container.name }}</Link
            >
            <span
                v-if="container.bundleInstanceId"
                class="text-xs text-muted-foreground"
                >{{ __('item.bundle_instance') }} #{{
                    container.bundleInstanceId
                }}</span
            >
            <span class="text-sm text-muted-foreground">{{
                Number(container.quantity).toLocaleString(undefined, {
                    maximumFractionDigits: 4,
                })
            }}</span>
        </div>
    </section>
</template>
