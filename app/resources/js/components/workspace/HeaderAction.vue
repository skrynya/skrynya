<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
defineProps<{ icon: string; label: string; disabled?: boolean }>();
</script>

<template>
    <Button
        type="button"
        :title="label"
        :aria-label="label"
        :disabled="disabled"
        variant="header"
        size="icon-sm"
    >
        <DynamicIcon :name="icon" class="size-4" />
    </Button>
</template>
