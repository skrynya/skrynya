<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import PrintQueueButton from '@/components/stickers/PrintQueueButton.vue';
import type { StickerIdentity } from '@/types/stickers';
import { Head } from '@inertiajs/vue3';
import EntityDetailLayout from './EntityDetailLayout.vue';
import EntityDetailActions from './EntityDetailActions.vue';
import EntitySectionBrowser from './EntitySectionBrowser.vue';
import EntitySectionHeader from './EntitySectionHeader.vue';
import DirectoryNavigationPanel from './DirectoryNavigationPanel.vue';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import type {
    EntitySectionEntry,
    EntitySectionPage,
} from '@/types/entity-sections';
defineProps<{
    config: EntityDetailsConfig;
    printTarget?: { organizationId: number; record: StickerIdentity };
}>();
defineEmits<{ edit: []; remove: []; 'section-action': [key: string] }>();
defineSlots<{
    header?(): unknown;
    actions?(): unknown;
    before?(): unknown;
    section?(props: { active: string | null }): unknown;
    toolbar?(props: { section: EntitySectionEntry }): unknown;
    related?(props: {
        section: EntitySectionEntry;
        page: EntitySectionPage;
    }): unknown;
    'custom-related'?(props: { section: EntitySectionEntry }): unknown;
    dialogs?(): unknown;
}>();
</script>
<template>
    <Head :title="config.title" />
    <EntityDetailLayout
        :title="config.title"
        :back-label="config.backLabel"
        :back-href="config.backHref"
        :hero="config.hero"
        :wide="config.wide"
    >
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <template
            v-if="
                $slots.actions ||
                printTarget ||
                config.actions?.canEdit ||
                config.actions?.canDelete
            "
            #actions
        >
            <div class="flex flex-wrap items-center justify-end gap-2">
                <EntityQrButton
                    v-if="printTarget"
                    :organization-id="printTarget.organizationId"
                    :record="printTarget.record"
                />
                <PrintQueueButton
                    v-if="printTarget"
                    :organization-id="printTarget.organizationId"
                    :record="printTarget.record"
                />
                <slot name="actions">
                    <EntityDetailActions
                        :can-edit="!!config.actions?.canEdit"
                        :can-delete="!!config.actions?.canDelete"
                        @edit="$emit('edit')"
                        @remove="$emit('remove')"
                    />
                </slot>
            </div>
        </template>
        <slot name="before" />
        <EntitySectionBrowser
            v-if="config.sections?.kind === 'related'"
            v-bind="config.sections.data"
            @action="$emit('section-action', $event)"
        >
            <template v-if="$slots.toolbar" #toolbar="scope"
                ><slot name="toolbar" v-bind="scope"
            /></template>
            <template v-if="$slots['custom-related']" #custom="scope"
                ><slot name="custom-related" v-bind="scope"
            /></template>
            <template v-if="$slots.related" #content="scope"
                ><slot name="related" v-bind="scope"
            /></template>
        </EntitySectionBrowser>
        <DirectoryNavigationPanel
            v-else-if="
                config.sections?.kind === 'custom' &&
                config.sections.layout === 'sidebar'
            "
            :tabs="config.sections.entries"
            :active="config.sections.active"
            :navigation-label="config.sections.label"
            :navigation-heading="config.sections.label"
            preserve-scroll
        >
            <slot name="section" :active="config.sections.active" />
        </DirectoryNavigationPanel>
        <div v-else class="min-w-0 space-y-5">
            <EntitySectionHeader
                v-if="
                    config.sections?.kind === 'custom' &&
                    config.sections.entries.length
                "
                :entries="config.sections.entries"
                :active="config.sections.active"
                :label="config.sections.label"
            />
            <slot
                name="section"
                :active="
                    config.sections?.kind === 'custom'
                        ? config.sections.active
                        : null
                "
            />
        </div>
    </EntityDetailLayout>
    <slot name="dialogs" />
</template>
