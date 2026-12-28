<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import type { ItemCardRow } from '@/types/items';

defineProps<{
    row: Pick<
        ItemCardRow,
        'href' | 'name' | 'brand' | 'brandAvatar' | 'description'
    >;
}>();
</script>
<template>
    <div class="min-w-0">
        <Link
            :href="row.href"
            class="block font-semibold break-words hover:text-brand"
            >{{ row.name }}</Link
        >
        <div
            v-if="row.brand"
            class="mt-1 flex min-w-0 items-center gap-1.5 text-sm text-muted-foreground"
        >
            <WorkspaceAvatar
                :image="row.brandAvatar?.image"
                :icon="row.brandAvatar?.icon"
                :color="row.brandAvatar?.color"
                color-mode="icon"
                fallback="award"
                size="small"
            />
            <span class="line-clamp-2 min-w-0 break-words">{{
                row.brand
            }}</span>
        </div>
        <p
            v-else-if="row.description"
            class="mt-1 line-clamp-2 text-sm text-muted-foreground"
        >
            {{ row.description }}
        </p>
    </div>
</template>
