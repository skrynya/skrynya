<script setup lang="ts">
import { computed } from 'vue';
import ContainerCard from './ContainerCard.vue';
import ContainerContentCards from './ContainerContentCards.vue';
import ContainerVisualization from './ContainerVisualization.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import type { EntityInformationEntry } from '@/types/entity-pages';
import DimensionSummary from '@/components/DimensionSummary.vue';
import { __ } from '@/composables/useTranslation';
import type {
    ContainerContentRow,
    ContainerDetailProps,
} from '@/types/containers';

const props = defineProps<
    Pick<
        ContainerDetailProps,
        | 'record'
        | 'contents'
        | 'children'
        | 'allContents'
        | 'visualization'
        | 'canEdit'
        | 'organization'
    > & {
        active: string | null;
        busy: boolean;
        addHref?: string;
    }
>();
defineEmits<{ remove: [row: ContainerContentRow] }>();
const fields = computed<EntityInformationEntry[]>(() => {
    const entries = [
        {
            key: 'container.code',
            value: props.record.code,
            icon: 'hash',
        },
        {
            key: 'container.type',
            value: props.record.type,
            icon: props.record.icon,
            avatar: {
                icon: props.record.icon,
                color: props.record.color,
                image: null,
            },
        },
        {
            key: 'container.storage',
            value: props.record.parentLabel,
            icon: 'map-pin',
        },
        {
            key: 'container.status',
            value: __(
                'common_ui.' + (props.record.isActive ? 'active' : 'inactive'),
            ),
            icon: props.record.isActive ? 'check-circle' : 'ban',
        },
    ];
    return entries
        .filter((field) => field.value != null && field.value !== '')
        .map((field) => ({ ...field, label: __(field.key) }));
});
</script>
<template>
    <section v-if="active === 'overview'" class="@container space-y-4">
        <h2 class="font-semibold">{{ __('container.information') }}</h2>
        <EntityInformationGrid
            :fields="fields"
            class="@min-[32rem]:grid-cols-2"
        />
        <DimensionSummary :value="record.dimension" class="mt-4" />
    </section>
    <ContainerContentCards
        v-else-if="active === 'contents' && contents"
        :page="contents"
        :recursive="false"
        :busy="busy"
        :add-href="addHref"
        @remove="$emit('remove', $event)"
    />
    <section
        v-else-if="active === 'children' && children"
        class="@container space-y-4"
    >
        <h2 class="font-semibold">{{ __('container.children') }}</h2>
        <div
            class="grid grid-cols-1 gap-4 @min-[32rem]:grid-cols-2 @min-[54rem]:grid-cols-3"
        >
            <ContainerCard
                v-for="child in children.data"
                :key="child.id"
                :row="child"
            />
        </div>
        <DirectoryPagination :page="children" preserve-scroll />
    </section>
    <ContainerVisualization
        v-else-if="active === 'layout' && visualization"
        :surface="visualization"
        :can-edit="canEdit"
        :organization-id="organization.id"
        :container-id="record.id"
        :key="visualization.key"
    />
    <ContainerContentCards
        v-else-if="active === 'all_contents' && allContents"
        :page="allContents"
        :recursive="true"
        :busy="busy"
    />
</template>
