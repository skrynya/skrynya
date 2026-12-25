<script setup lang="ts">
import CountryFlag from '@/components/CountryFlag.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import type { ReferenceRow } from '@/types/system-settings';
import ReferenceCardBody from './ReferenceCardBody.vue';

defineProps<{
    row: ReferenceRow;
    icons: boolean;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: []; remove: [] }>();
</script>

<template>
    <article
        class="entity-state-surface flex min-w-0 gap-3 rounded-xl border p-4 shadow-xs"
        :data-entity-active="row.active"
        :class="icons ? 'flex-col items-center text-center' : 'items-start'"
    >
        <div
            class="entity-state-media flex shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand"
            :class="icons ? 'size-12' : 'size-10'"
        >
            <CountryFlag v-if="row.flag" :code="row.flag" />
            <DynamicIcon
                v-else
                :name="row.icon"
                fallback="image"
                :class="icons ? 'size-7' : 'size-5'"
            />
        </div>
        <ReferenceCardBody :row="row" :icons="icons" />
        <DirectoryRowActions
            :name="row.name"
            :editable="canEdit && !!row.edit"
            :deletable="canDelete"
            compact
            :class="icons && 'mt-auto'"
            @edit="$emit('edit')"
            @remove="$emit('remove')"
        />
    </article>
</template>
