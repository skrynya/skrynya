<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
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
                v-if="row.code"
                class="block font-mono text-xs break-all text-muted-foreground"
                >{{ row.code }}</span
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
        <div
            v-if="row.stats.length || row.isActive !== undefined"
            class="flex flex-wrap gap-2"
        >
            <Badge
                v-if="row.isActive !== undefined"
                variant="outline"
                class="gap-1.5"
                ><DynamicIcon
                    :name="row.isActive ? 'check' : 'ban'"
                    class="size-3.5"
                />{{
                    __(row.isActive ? 'location.active' : 'location.inactive')
                }}</Badge
            >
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
        <p
            v-if="row.description"
            class="text-sm break-words text-muted-foreground"
        >
            {{ row.description }}
        </p>
    </DirectoryImageCard>
</template>
