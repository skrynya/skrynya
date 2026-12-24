<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import DialogHeader from './DialogHeader.vue';
import DialogTitle from './DialogTitle.vue';
import DialogDescription from './DialogDescription.vue';

defineProps<{
    icon: string;
    title: string;
    description: string;
    destructive?: boolean;
}>();
</script>

<template>
    <DialogHeader class="pr-8 text-left sm:pr-20">
        <div class="flex items-center gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl border"
                :class="destructive
                    ? 'border-red-500/20 bg-red-500/10 text-red-600 dark:text-red-400'
                    : 'border-brand-tint/20 bg-brand-tint/10 text-brand'"
            >
                <DynamicIcon :name="icon" class="size-5" />
            </span>
            <div class="min-w-0 flex-1">
                <DialogTitle class="text-base leading-snug font-bold break-words sm:text-lg">{{ title }}</DialogTitle>
                <DialogDescription class="mt-1 text-xs leading-relaxed break-words text-gray-500 dark:text-gray-400">{{ description }}</DialogDescription>
            </div>
        </div>
    </DialogHeader>
</template>
