<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import { itemPageSelection } from './itemPageSelection';

const props = defineProps<{
    pageIds: number[];
    selectedIds: number[];
    reviewHref: string;
    busy: boolean;
    error?: string;
}>();
defineEmits<{
    togglePage: [change: { item_ids: number[]; selected: boolean }];
    clear: [];
}>();
const page = computed(() =>
    itemPageSelection(props.pageIds, props.selectedIds),
);
</script>

<template>
    <div
        role="group"
        :aria-label="__('item.selection_label')"
        class="flex min-w-0 flex-wrap items-center gap-2"
    >
        <Button
            v-if="pageIds.length"
            type="button"
            role="checkbox"
            :aria-checked="page.checked"
            variant="outline"
            :disabled="busy"
            @click="$emit('togglePage', page.change)"
        >
            <DynamicIcon
                :name="
                    page.all
                        ? 'square-check'
                        : page.checked === 'mixed'
                          ? 'square-minus'
                          : 'square'
                "
            />
            {{
                __(page.all ? 'item.deselect_page' : 'item.select_page', {
                    count: pageIds.length,
                })
            }}
        </Button>
        <Button as-child :variant="selectedIds.length ? 'default' : 'outline'">
            <Link
                :href="reviewHref"
                :aria-disabled="busy || undefined"
                :class="{ 'pointer-events-none opacity-50': busy }"
            >
                <DynamicIcon name="package-plus" />{{
                    __('item.view_selection', { count: selectedIds.length })
                }}
            </Link>
        </Button>
        <Button
            v-if="selectedIds.length"
            variant="ghost"
            type="button"
            size="icon-sm"
            :disabled="busy"
            :aria-label="__('container.clear_draft')"
            :title="__('container.clear_draft')"
            @click="$emit('clear')"
        >
            <DynamicIcon name="x" />
        </Button>
        <span
            v-if="page.hiddenCount"
            role="status"
            class="text-xs text-muted-foreground"
            >{{
                __('item.selection_hidden', { count: page.hiddenCount })
            }}</span
        >
        <p v-if="error" role="alert" class="basis-full text-sm text-error-text">
            {{ error }}
        </p>
    </div>
</template>
