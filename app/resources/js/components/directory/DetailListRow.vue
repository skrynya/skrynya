<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
defineProps<{ title: string; icon: string; subtitle?: string }>();
</script>

<template>
    <li
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 bg-white px-4 py-3.5 shadow-xs sm:px-5 dark:border-gray-700/60 dark:bg-gray-800"
    >
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-300"
                ><DynamicIcon :name="icon" fallback="folder" class="size-4"
            /></span>
            <div class="min-w-0">
                <div
                    class="font-semibold break-words text-gray-800 dark:text-gray-100"
                >
                    {{ title }}
                </div>
                <div
                    v-if="subtitle"
                    class="text-xs text-gray-500 dark:text-gray-400"
                >
                    {{ subtitle }}
                </div>
            </div>
        </div>
        <div
            v-if="$slots.default"
            class="flex flex-wrap items-center justify-end gap-1.5"
        >
            <slot />
        </div>
    </li>
</template>
