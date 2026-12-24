<script setup lang="ts">
import { Button } from '@/components/ui/button';
defineProps<{ options: { key: string; label: string }[] }>();
const selected = defineModel<string>({ required: true });
</script>

<template>
    <div
        class="inline-flex max-w-full gap-1 overflow-x-auto rounded-lg border border-border bg-muted/50 p-0.5"
    >
        <Button
            v-for="option in options"
            :key="option.key"
            type="button"
            variant="filter"
            size="filter"
            :aria-pressed="selected === option.key"
            @click="selected = option.key"
        >
            {{ option.label }}
        </Button>
    </div>
</template>
