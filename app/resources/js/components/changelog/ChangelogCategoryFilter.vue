<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/changelog';

defineProps<{ categories: string[]; active: string }>();
</script>
<template>
    <nav :aria-label="__('location.filters')" class="flex flex-wrap gap-2">
        <Link
            v-for="category in ['all', ...categories]"
            :key="category"
            :href="index.url({ query: category === 'all' ? {} : { category } })"
            :aria-current="active === category ? 'true' : undefined"
            preserve-scroll
            class="inline-flex min-h-9 items-center rounded-lg border px-3 text-sm font-medium transition-colors"
            :class="
                active === category
                    ? 'border-brand bg-brand-tint/15 text-brand'
                    : 'border-border bg-card text-muted-foreground hover:bg-muted hover:text-foreground'
            "
            >{{ __('changelog.' + category) }}</Link
        >
    </nav>
</template>
