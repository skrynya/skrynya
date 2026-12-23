<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { useOnboardingContext } from '../context';

const { reviewSections } = useOnboardingContext();
</script>

<template>
    <div class="space-y-3">
        <section
            v-for="section in reviewSections"
            :key="section.key"
            :aria-labelledby="'review-' + section.key"
            class="overflow-hidden rounded-xl border border-border"
        >
            <h2
                :id="'review-' + section.key"
                class="flex items-center gap-2.5 border-b border-border bg-muted/40 px-3 py-3 text-sm font-semibold"
            >
                <DynamicIcon
                    :name="section.icon"
                    class="size-4 shrink-0 text-muted-foreground"
                />
                {{ section.label }}
            </h2>
            <dl class="divide-y divide-border px-3 text-sm">
                <div
                    v-for="row in section.rows"
                    :key="row.key"
                    class="flex items-start justify-between gap-3 py-2.5"
                >
                    <dt class="min-w-0 text-muted-foreground">
                        {{ row.label }}
                    </dt>
                    <dd
                        :class="[
                            'max-w-[60%] min-w-0 text-right',
                            (row.icon || row.image) &&
                                'flex items-center justify-end gap-2',
                            !row.plain && 'font-medium',
                            row.breakAll && 'break-all',
                        ]"
                    >
                        <img
                            v-if="row.image"
                            :src="row.image"
                            :alt="row.label"
                            class="size-8 shrink-0 rounded object-contain"
                        />
                        <DynamicIcon
                            v-else-if="row.icon"
                            :name="row.icon"
                            class="size-4 shrink-0"
                        />
                        {{ row.value }}
                    </dd>
                </div>
            </dl>
        </section>
    </div>
</template>
