<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import type { CatalogRow } from '@/types/catalog';

defineProps<{
    row: CatalogRow;
    fallback: string;
    editable: boolean;
    deletable: boolean;
}>();
defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <DirectoryImageCard>
        <template #avatar>
            <WorkspaceAvatar
                :image="row.image"
                :icon="row.icon"
                :color="row.color"
                :color-mode="row.colorMode"
                :fallback="fallback"
                size="large"
                cover
            />
        </template>
        <template #title>
            <Link
                :href="row.href"
                class="block min-w-0 font-semibold break-words hover:text-brand"
                >{{ row.name }}</Link
            >
            <span
                v-if="row.parent"
                class="block truncate text-sm text-muted-foreground"
                >{{ row.parent.name }}</span
            >
        </template>
        <template #actions>
            <DirectoryRowActions
                :name="row.name"
                :editable="editable"
                :deletable="deletable"
                responsive
                @edit="$emit('edit')"
                @remove="$emit('remove')"
            />
        </template>
        <div v-if="row.stats.length" class="flex flex-wrap gap-2">
            <Badge
                v-for="stat in row.stats"
                :key="stat.key"
                variant="outline"
                class="gap-1.5"
            >
                <DynamicIcon :name="stat.icon" class="size-3.5" />{{
                    stat.label
                }}: {{ stat.count }}
            </Badge>
        </div>
    </DirectoryImageCard>
</template>
