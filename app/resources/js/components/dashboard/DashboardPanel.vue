<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
defineProps<{ title: string; icon: string; description?: string }>();
</script>
<template>
    <section
        class="min-w-0 rounded-xl border border-border bg-card p-4 shadow-xs sm:p-5"
    >
        <header class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2
                    class="flex items-center gap-2 font-semibold text-card-foreground"
                >
                    <DynamicIcon
                        :name="icon"
                        class="size-4 shrink-0 text-brand"
                    />{{ title }}
                </h2>
                <p
                    v-if="description"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <slot name="actions" />
        </header>
        <slot />
    </section>
</template>
