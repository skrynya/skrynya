<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps<{
    href: string | null;
    label: string;
    compact?: boolean;
    preserveScroll?: boolean;
    preserveState?: boolean;
}>();
</script>

<template>
    <Button
        v-if="href"
        as-child
        variant="outline"
        :size="compact ? 'sm' : 'default'"
    >
        <Link
            :href="href"
            :preserve-scroll="preserveScroll"
            :preserve-state="preserveState"
            >{{ label }}</Link
        >
    </Button>
    <Button
        v-else
        disabled
        variant="outline"
        :size="compact ? 'sm' : 'default'"
    >
        {{ label }}
    </Button>
</template>
