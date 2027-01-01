<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';

defineProps<{ name: string; selected?: boolean; disabled?: boolean }>();
defineEmits<{ select: [] }>();
</script>

<template>
    <Button
        type="button"
        role="checkbox"
        size="icon-lg"
        :variant="selected ? 'default' : 'outline'"
        :disabled="disabled"
        :aria-checked="!!selected"
        :aria-label="__('item.select_named', { name })"
        :title="
            __(selected ? 'item.deselect_named' : 'item.select_named', { name })
        "
        class="z-10 shrink-0 rounded-lg shadow-sm"
        :class="selected ? '' : 'bg-card text-muted-foreground'"
        @click="$emit('select')"
    >
        <DynamicIcon
            :name="selected ? 'square-check' : 'square'"
            class="size-5"
        />
    </Button>
</template>
