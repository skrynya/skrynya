<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';

withDefaults(defineProps<{ label: string; size?: 'default' | 'lg' }>(), {
    size: 'default',
});
</script>

<template>
    <Button
        type="button"
        :size="size"
        :aria-label="label"
        :title="label"
        class="max-sm:size-9 max-sm:gap-0 max-sm:p-0 max-sm:has-[>svg]:px-0"
    >
        <DynamicIcon name="plus" class="size-4" />
        <span class="max-sm:sr-only">{{ label }}</span>
    </Button>
</template>
