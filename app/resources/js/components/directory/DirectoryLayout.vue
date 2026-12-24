<script setup lang="ts">
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <div class="mx-auto w-full max-w-[96rem] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <header
            class="mb-6 flex flex-wrap items-start justify-between gap-4 sm:mb-8"
        >
            <div class="min-w-0 flex-1">
                <h1
                    class="text-2xl font-bold tracking-tight text-gray-800 md:text-3xl dark:text-gray-100"
                >
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    {{ description }}
                </p>
            </div>
            <slot name="actions" />
        </header>
        <div
            v-if="$slots.toolbar"
            class="mb-5 flex flex-wrap items-center justify-between gap-3"
        >
            <slot name="toolbar" />
        </div>
        <slot />
        <div v-if="$slots.pagination" class="mt-6">
            <slot name="pagination" />
        </div>
    </div>
</template>
