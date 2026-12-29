<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import ItemCard from '@/components/items/ItemCard.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { ContainerContentRow } from '@/types/containers';
import type { EntityDirectoryData } from '@/types/entity-pages';

defineProps<{
    page: EntityDirectoryData<ContainerContentRow>;
    recursive: boolean;
    busy: boolean;
    addHref?: string;
}>();
defineEmits<{ remove: [row: ContainerContentRow] }>();
</script>

<template>
    <section class="@container space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">
                {{
                    __(
                        recursive
                            ? 'container.all_contents'
                            : 'container.contents',
                    )
                }}
            </h2>
            <slot name="toolbar" />
            <Button
                v-if="addHref && !recursive"
                as-child
                size="sm"
                variant="outline"
            >
                <Link :href="addHref"
                    ><DynamicIcon name="plus" />{{
                        __('container.add_contents')
                    }}</Link
                >
            </Button>
        </div>
        <p v-if="recursive" class="text-sm text-muted-foreground">
            {{ __('container.all_contents_hint') }}
        </p>
        <p
            v-if="!page.data.length"
            class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground"
        >
            {{ __('container.contents_empty') }}
        </p>
        <div
            v-else
            class="grid grid-cols-1 gap-4 @min-[32rem]:grid-cols-2 @min-[54rem]:grid-cols-3"
        >
            <ItemCard
                v-for="item in page.data"
                :key="item.placementId"
                :row="item"
                :editable="false"
                :deletable="false"
                :quantity-label="__('container.placed_quantity')"
            >
                <template #actions>
                    <div class="flex shrink-0 items-center gap-1">
                        <slot name="item-actions" :item="item" />
                        <Button
                            v-if="!recursive && item.canRemove"
                            type="button"
                            variant="outline"
                            size="icon-sm"
                            :disabled="busy"
                            :aria-label="__('container.remove_placement')"
                            :title="__('container.remove_placement')"
                            @click="$emit('remove', item)"
                        >
                            <DynamicIcon name="log-out" class="size-4" />
                        </Button>
                    </div>
                </template>
                <template
                    v-if="
                        item.sourceContainer ||
                        item.serialNumber ||
                        item.bundleInstanceId
                    "
                    #footer
                >
                    <div
                        class="mt-auto space-y-2 border-t border-border pt-3 text-xs"
                    >
                        <Link
                            v-if="item.sourceContainer"
                            :href="item.sourceContainer.href"
                            class="flex min-w-0 items-center gap-2 text-muted-foreground hover:text-brand"
                        >
                            <DynamicIcon
                                name="box"
                                class="size-4 shrink-0 text-brand"
                            />
                            <span class="min-w-0 break-words"
                                >{{ __('container.contents_source') }}:
                                <span class="font-medium">{{
                                    item.sourceContainer.name
                                }}</span
                                ><span v-if="item.sourceContainer.code">
                                    · {{ item.sourceContainer.code }}</span
                                ></span
                            >
                        </Link>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge v-if="item.serialNumber" variant="outline"
                                ><DynamicIcon name="hash" class="size-3.5" />{{
                                    __('container.serial_number')
                                }}: {{ item.serialNumber }}</Badge
                            >
                            <Badge
                                v-if="item.bundleInstanceId"
                                variant="outline"
                                ><DynamicIcon name="boxes" class="size-3.5" />{{
                                    __('container.bundle_instance')
                                }}
                                #{{ item.bundleInstanceId }}</Badge
                            >
                        </div>
                    </div>
                </template>
            </ItemCard>
        </div>
        <DirectoryPagination :page="page" preserve-scroll />
    </section>
</template>
