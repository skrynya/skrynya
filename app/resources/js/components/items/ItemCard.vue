<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { ItemRow } from '@/types/items';

defineProps<{ row: ItemRow; editable: boolean; deletable: boolean }>();
defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <article
        class="min-w-0 overflow-hidden rounded-xl border border-border bg-card shadow-sm"
    >
        <Link
            :href="row.href"
            class="relative grid aspect-video place-items-center overflow-hidden border-b border-border bg-muted/40"
        >
            <img
                v-if="row.image || row.imageHeader"
                :src="row.image ?? row.imageHeader ?? ''"
                alt=""
                class="absolute inset-0 size-full object-contain p-2"
                loading="lazy"
            />
            <DynamicIcon
                v-else
                :name="row.icon || 'package'"
                class="size-12 text-muted-foreground"
            />
        </Link>
        <div class="space-y-3 p-4">
            <div class="flex items-start justify-between gap-3">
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
                <DirectoryRowActions
                    :name="row.name"
                    :editable="editable"
                    :deletable="deletable"
                    responsive
                    @edit="$emit('edit')"
                    @remove="$emit('remove')"
                />
            </div>
            <div class="flex flex-wrap gap-2">
                <Badge v-if="row.variantGroupId" variant="outline"
                    ><DynamicIcon name="layers" class="size-3.5" />{{
                        __('item.variant')
                    }}</Badge
                >
                <Badge v-if="row.bundleMode" variant="outline"
                    ><DynamicIcon name="boxes" class="size-3.5" />{{
                        __('item.bundle_' + row.bundleMode)
                    }}</Badge
                >
                <Badge v-if="row.itemType" variant="outline">{{
                    row.itemType
                }}</Badge>
                <Badge :variant="'outline'" class="gap-1.5"
                    ><DynamicIcon name="boxes" class="size-3.5" />{{
                        __('item.quantity')
                    }}:
                    {{
                        Number(row.quantity).toLocaleString(undefined, {
                            maximumFractionDigits: 4,
                        })
                    }}
                    {{ row.unit }}</Badge
                >
                <Badge v-if="row.ean" variant="outline" class="gap-1.5"
                    ><DynamicIcon name="barcode" class="size-3.5" />{{
                        row.ean
                    }}</Badge
                >
            </div>
        </div>
    </article>
</template>
