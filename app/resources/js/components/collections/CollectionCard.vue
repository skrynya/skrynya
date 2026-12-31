<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { CollectionRow } from '@/types/collections';
defineProps<{ row: CollectionRow; editable: boolean; deletable: boolean }>();
defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <DirectoryImageCard :active="row.isActive">
        <template v-if="row.imageHeader" #cover
            ><img
                :src="row.imageHeader"
                alt=""
                class="aspect-[2560/440] w-full object-cover"
        /></template>
        <template #avatar
            ><WorkspaceAvatar
                :image="row.image"
                :icon="row.icon"
                :color="row.color"
                fallback="disc"
                size="large"
                cover
        /></template>
        <template #title
            ><Link
                :href="row.href"
                class="block min-w-0 font-semibold break-words hover:text-brand"
                >{{ row.name }}</Link
            >
            <p v-if="row.code" class="text-xs break-all text-muted-foreground">
                {{ row.code }}
            </p></template
        >
        <template #actions
            ><DirectoryRowActions
                :name="row.name"
                :editable="editable"
                :deletable="deletable"
                responsive
                @edit="$emit('edit')"
                @remove="$emit('remove')"
        /></template>
        <div class="flex flex-wrap gap-1.5">
            <EntityStatusBadge :active="row.isActive" />
            <Badge v-if="row.itemsCount !== null" variant="outline"
                >{{ __('collection.items') }}: {{ row.itemsCount }}</Badge
            >
        </div>
        <p
            v-if="row.description"
            class="line-clamp-2 text-sm text-muted-foreground"
        >
            {{ row.description }}
        </p>
    </DirectoryImageCard>
</template>
