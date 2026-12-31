<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/background-tasks';
import type { TaskScope } from '@/types/background-tasks';

defineProps<{
    scope: TaskScope;
    availableScopes: TaskScope['type'][];
    organizationName: string | null;
    hasActive: boolean;
}>();
defineEmits<{ refresh: [] }>();
</script>
<template>
    <header
        class="flex flex-wrap items-center justify-between gap-4 border-b border-border pb-4"
    >
        <div class="flex items-center gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-tint/15 text-brand"
                ><DynamicIcon name="clock" class="size-6"
            /></span>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        {{ __('background_tasks.title') }}
                    </h1>
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-success/30 bg-success/10 text-success-text"
                        ><span
                            class="size-1.5 animate-pulse rounded-full bg-success"
                        />{{ __('background_tasks.live') }}</Badge
                    >
                </div>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ __('background_tasks.description') }}
                </p>
            </div>
        </div>
        <Button variant="outline" size="sm" @click="$emit('refresh')"
            ><DynamicIcon
                name="refresh-cw"
                :class="{ 'animate-spin': hasActive }"
            />{{ __('background_tasks.refresh') }}</Button
        >
    </header>
    <nav
        :aria-label="__('background_tasks.scope')"
        class="flex flex-wrap gap-2"
    >
        <Link
            v-for="tab in availableScopes"
            :key="tab"
            :href="index.url({ query: { scope: tab } })"
            class="rounded-lg border border-border px-4 py-2 text-sm font-medium"
            :class="
                scope.type === tab
                    ? 'bg-card text-brand shadow-xs'
                    : 'text-muted-foreground'
            "
            :aria-current="scope.type === tab ? 'page' : undefined"
            >{{
                tab === 'global'
                    ? __('background_tasks.global')
                    : organizationName
            }}</Link
        >
    </nav>
</template>
