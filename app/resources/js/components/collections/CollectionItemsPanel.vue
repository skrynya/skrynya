<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import { move, remove } from '@/routes/item-collections';
import CollectionItemPicker from './CollectionItemPicker.vue';
import type { CollectionItemsPage, CollectionItem } from '@/types/collections';
const props = defineProps<{
    organization: number;
    collection: number;
    page: CollectionItemsPage;
    canManage: boolean;
}>();
const open = ref(false);
const busy = ref(false);
function change(row: CollectionItem, direction: 'up' | 'down' | 'remove') {
    if (busy.value) return;
    busy.value = true;
    const ids = {
        organization: props.organization,
        collection: props.collection,
        item: row.id,
    };
    const options = {
        preserveScroll: true,
        onFinish: () => (busy.value = false),
    };
    if (direction === 'remove') router.delete(remove.url(ids), options);
    else router.patch(move.url(ids), { direction }, options);
}
</script>
<template>
    <section
        class="space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 font-semibold">
                {{ __('collection.items') }}
                <Badge variant="secondary">{{ page.total }}</Badge>
            </h2>
            <Button v-if="canManage" type="button" @click="open = true"
                ><DynamicIcon name="plus" class="size-4" />{{
                    __('collection.add_items')
                }}</Button
            >
        </div>
        <p
            v-if="!page.data.length"
            class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground"
        >
            {{ __('collection.empty_items') }}
        </p>
        <div v-else class="grid gap-3 sm:grid-cols-2">
            <article
                v-for="(row, index) in page.data"
                :key="row.id"
                class="flex items-center gap-3 rounded-xl border border-border p-3"
            >
                <Link
                    :href="row.href"
                    class="flex min-w-0 flex-1 items-center gap-3 hover:text-brand"
                >
                    <WorkspaceAvatar
                        :image="row.image"
                        :icon="row.icon"
                        fallback="package"
                        size="card"
                    />
                    <span class="min-w-0 text-sm font-medium break-words">{{
                        row.name
                    }}</span>
                </Link>
                <div v-if="canManage" class="flex shrink-0 gap-0.5">
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        :aria-label="__('collection.move_up')"
                        :title="__('collection.move_up')"
                        :disabled="
                            busy || (page.current_page === 1 && index === 0)
                        "
                        @click="change(row, 'up')"
                        ><DynamicIcon name="chevron-up" class="size-4"
                    /></Button>
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        :aria-label="__('collection.move_down')"
                        :title="__('collection.move_down')"
                        :disabled="
                            busy ||
                            (page.current_page === page.last_page &&
                                index === page.data.length - 1)
                        "
                        @click="change(row, 'down')"
                        ><DynamicIcon name="chevron-down" class="size-4"
                    /></Button>
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost-destructive"
                        :aria-label="__('collection.remove_item')"
                        :title="__('collection.remove_item')"
                        :disabled="busy"
                        @click="change(row, 'remove')"
                        ><DynamicIcon name="x" class="size-4"
                    /></Button>
                </div>
            </article>
        </div>
        <DirectoryPagination :page="page" preserve-scroll />
    </section>
    <CollectionItemPicker
        v-if="canManage"
        v-model:open="open"
        :organization="organization"
        :collection="collection"
    />
</template>
