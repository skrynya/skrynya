<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { __ } from '@/composables/useTranslation';
import EntitySectionHeader from './EntitySectionHeader.vue';
import DetailListSection from './DetailListSection.vue';
import EntitySectionCard from './EntitySectionCard.vue';
import type { EntitySections } from '@/types/entity-sections';

const props = defineProps<EntitySections>();
const emit = defineEmits<{ action: [key: string] }>();
const current = computed(() =>
    props.sectionNavigation.find(({ key }) => key === props.activeSection),
);
const page = computed(() =>
    current.value ? props.sections[current.value.key] : undefined,
);
</script>

<template>
    <div v-if="sectionNavigation.length && current" class="@container min-w-0">
        <DetailListSection
            v-if="page"
            :key="current.key"
            :title="current.label"
            :icon="current.icon"
            :count="page.total"
            :empty="!page.data.length"
            :empty-label="current.emptyLabel"
            :page="page"
            :previous="__('access.previous')"
            :next="__('access.next')"
            page-label=""
            embedded
            grid
        >
            <template #header>
                <EntitySectionHeader
                    class="mb-4"
                    :entries="sectionNavigation"
                    :active="activeSection"
                    :label="__('common_ui.entity_sections')"
                >
                    <slot name="toolbar" :section="current">
                        <Button
                            v-if="current.action"
                            type="button"
                            class="ms-auto mb-1.5"
                            @click="emit('action', current.action.key)"
                        >
                            <DynamicIcon :name="current.action.icon" />{{
                                current.action.label
                            }}
                        </Button>
                    </slot>
                </EntitySectionHeader>
                <h2 class="sr-only">{{ current.label }}</h2>
            </template>
            <template v-if="$slots.content" #content>
                <slot name="content" :section="current" :page="page" />
            </template>
            <template #empty>
                <div
                    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border bg-card px-5 py-10 text-center"
                >
                    <WorkspaceAvatar
                        :icon="current.icon"
                        :fallback="'box'"
                        size="card"
                    />
                    <p class="text-sm text-muted-foreground">
                        {{ current.emptyLabel }}
                    </p>
                </div>
            </template>
            <EntitySectionCard
                v-for="row in page.data"
                :key="row.id"
                :row="row"
                :fallback="current.icon"
            />
        </DetailListSection>
        <section v-else-if="$slots.custom" class="space-y-4">
            <EntitySectionHeader
                :entries="sectionNavigation"
                :active="activeSection"
                :label="__('common_ui.entity_sections')"
            />
            <slot name="custom" :section="current" />
        </section>
    </div>
    <p
        v-else
        class="rounded-xl border border-border bg-card p-5 text-sm text-muted-foreground"
    >
        {{ __('common_ui.entity_sections_empty') }}
    </p>
</template>
