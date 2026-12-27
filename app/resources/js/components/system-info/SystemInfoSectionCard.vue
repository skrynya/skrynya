<script setup lang="ts">
import SystemInfoIcon from './SystemInfoIcon.vue';
import SystemInfoStatus from './SystemInfoStatus.vue';
import type { SystemInfoSection } from '@/types/system-info';

defineProps<{ section: SystemInfoSection }>();
</script>

<template>
    <section
        class="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
    >
        <h3 class="mb-3 flex items-center gap-2.5 font-semibold">
            <SystemInfoIcon
                :name="section.icon"
                :dark-name="section.darkIcon"
            />
            {{ section.title }}
        </h3>
        <dl class="divide-y divide-border">
            <div
                v-for="field in section.fields"
                :key="field.key"
                class="grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1fr)] items-center gap-3 py-2.5 text-sm"
            >
                <dt
                    class="flex min-w-0 items-center gap-2 break-words text-muted-foreground"
                >
                    <SystemInfoIcon
                        v-if="field.icon"
                        :name="field.icon"
                        :dark-name="field.darkIcon"
                        compact
                    />
                    <span class="min-w-0">{{ field.label }}</span>
                </dt>
                <dd
                    class="min-w-0 justify-self-end text-right font-medium break-words"
                >
                    <SystemInfoStatus
                        v-if="field.tone"
                        :value="field.value"
                        :tone="field.tone"
                    />
                    <span v-else class="break-all">{{ field.value }}</span>
                </dd>
            </div>
        </dl>
    </section>
</template>
