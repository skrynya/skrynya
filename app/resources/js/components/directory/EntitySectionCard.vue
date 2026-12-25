<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import EntityStatusBadge from './EntityStatusBadge.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import type { EntitySectionRow } from '@/types/entity-sections';

defineProps<{ row: EntitySectionRow; fallback: string }>();
</script>

<template>
    <li class="min-w-0">
        <component
            :is="row.href ? Link : 'div'"
            v-bind="row.href ? { href: row.href } : {}"
            class="entity-state-surface group flex h-full min-w-0 items-center gap-3 rounded-xl border p-4 shadow-xs"
            :data-entity-active="row.isActive"
            :class="
                row.href
                    ? 'transition-colors hover:border-brand-tint hover:bg-brand-tint/5 focus-visible:ring-2 focus-visible:ring-ring'
                    : ''
            "
        >
            <WorkspaceAvatar
                class="entity-state-media"
                :image="row.image"
                :icon="row.icon"
                :color="row.color"
                :color-mode="row.colorMode"
                :fallback="fallback"
                size="card"
                cover
            />
            <div class="min-w-0 flex-1 space-y-1">
                <div
                    class="font-semibold break-words text-card-foreground"
                    :class="row.href ? 'group-hover:text-brand' : ''"
                >
                    {{ row.name }}
                </div>
                <slot name="details">
                    <EntityStatusBadge
                        v-if="row.isActive !== undefined"
                        :active="row.isActive"
                    />
                    <div
                        v-if="row.stats?.length"
                        class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground"
                    >
                        <span
                            v-for="stat in row.stats"
                            :key="stat.key"
                            class="inline-flex items-center gap-1"
                        >
                            <DynamicIcon
                                :name="stat.icon"
                                class="size-3.5 shrink-0"
                            />{{ stat.label }}:
                            <span class="tabular-nums">{{ stat.count }}</span>
                        </span>
                    </div>
                    <p
                        v-else-if="row.subtitle"
                        class="text-xs break-words text-muted-foreground"
                    >
                        {{ row.subtitle }}
                    </p>
                </slot>
            </div>
            <DynamicIcon
                v-if="row.href"
                name="chevron-right"
                class="size-4 shrink-0 text-muted-foreground group-hover:text-brand"
                aria-hidden="true"
            />
        </component>
    </li>
</template>
