<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import CatalogModal from '@/components/catalog/CatalogModal.vue';
import { catalogRoutes } from '@/components/catalog/catalogRoutes';
import { useCatalogDialog } from '@/components/catalog/useCatalogDialog';
import { __ } from '@/composables/useTranslation';
import type { CatalogDetailProps } from '@/types/catalog';
import type { EntityDetailsConfig } from '@/types/entity-pages';

const props = defineProps<CatalogDetailProps>();
const { open, row, removing, show } = useCatalogDialog(props);
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.name,
    backLabel: __('catalog.' + props.entity + '.title'),
    backHref: catalogRoutes(props.kind).organization.url(props.organization.id),
    hero: {
        image: props.record.image,
        icon: props.record.icon,
        color: props.record.color,
        colorMode: props.record.colorMode,
        fallback: props.icon,
        avatarCover: true,
    },
    actions: { canEdit: props.canEdit, canDelete: props.canDelete },
    sections: {
        kind: 'related',
        data: {
            sectionNavigation: props.sectionNavigation,
            activeSection: props.activeSection,
            sections: props.sections,
        },
    },
}));
</script>
<template>
    <EntityDetailsPage
        :config="config"
        @edit="show(record)"
        @remove="show(record, true)"
    >
        <template v-if="record.parent || record.color || record.code" #before>
            <div
                class="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4 text-sm"
            >
                <span v-if="record.code"
                    >{{ __('catalog.fields.code') }}: {{ record.code }}</span
                >
                <span v-if="record.isActive !== undefined">{{
                    __(
                        record.isActive
                            ? 'location.active'
                            : 'location.inactive',
                    )
                }}</span>
                <p
                    v-if="record.description"
                    class="basis-full text-muted-foreground"
                >
                    {{ record.description }}
                </p>
                <Link
                    v-if="record.parent"
                    :href="
                        catalogRoutes('categories').show.url({
                            organization: organization.id,
                            record: record.parent.id,
                        })
                    "
                    class="font-medium text-brand"
                    >{{ __('catalog.fields.parent_id') }}:
                    {{ record.parent.name }}</Link
                >
                <span
                    v-if="record.color"
                    class="inline-flex items-center gap-2"
                >
                    <span
                        class="size-5 rounded-full border border-border"
                        :style="{ backgroundColor: record.color }"
                    />{{ __('catalog.fields.color') }}: {{ record.color }}
                </span>
            </div>
        </template>
        <template #dialogs>
            <CatalogModal
                v-model:open="open"
                :context="props"
                :row="row"
                :removing="removing"
            />
        </template>
    </EntityDetailsPage>
</template>
