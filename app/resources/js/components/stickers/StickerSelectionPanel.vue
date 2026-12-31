<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { __ } from '@/composables/useTranslation';
import {
    stickerIcons,
    stickerKey,
    type StickerType,
    type StickerIdentity,
} from '@/types/stickers';
import type { PrintableEntity } from './engine/types';
defineProps<{
    types: StickerType[];
    options: PrintableEntity[];
    selected: (StickerIdentity & {
        title: string;
        code: string;
        copies: number;
    })[];
    loading: boolean;
    failed: boolean;
}>();
const search = defineModel<string>('search', { required: true });
const type = defineModel<StickerType | 'all'>('type', { required: true });
defineEmits<{
    toggle: [record: StickerIdentity];
    remove: [record: StickerIdentity];
    clear: [];
    copies: [record: StickerIdentity, value: string];
}>();
</script>
<template>
    <section class="space-y-4">
        <div class="rounded-xl border bg-card p-4">
            <h2 class="mb-3 font-semibold">
                {{ __('stickers.select_entities') }}
            </h2>
            <div class="flex flex-wrap gap-2">
                <input
                    v-model="search"
                    type="search"
                    :placeholder="__('stickers.search')"
                    class="min-w-0 flex-1 rounded-lg border bg-card px-3 py-2 text-sm"
                />
                <select
                    v-model="type"
                    :aria-label="__('stickers.entity_types')"
                    class="max-w-full rounded-lg border bg-card px-3 py-2 text-sm"
                >
                    <option value="all">{{ __('stickers.all') }}</option>
                    <option v-for="kind in types" :key="kind" :value="kind">
                        {{ __('stickers.entity_' + kind) }}
                    </option>
                </select>
            </div>
            <div class="mt-3 max-h-72 space-y-1 overflow-y-auto">
                <p v-if="loading" class="p-2 text-sm text-muted-foreground">
                    {{ __('common_ui.loading') }}
                </p>
                <p v-else-if="failed" class="p-2 text-sm text-error-text">
                    {{ __('common_ui.error') }}
                </p>
                <p
                    v-else-if="!options.length"
                    class="p-2 text-sm text-muted-foreground"
                >
                    {{ __('stickers.empty') }}
                </p>
                <button
                    v-for="row in options"
                    :key="row.type + ':' + row.id"
                    type="button"
                    class="flex w-full items-center gap-2 rounded-lg p-2 text-left text-sm hover:bg-muted"
                    @click="
                        $emit('toggle', { type: row.type, id: Number(row.id) })
                    "
                >
                    <WorkspaceAvatar
                        :image="row.image"
                        :fallback="stickerIcons[row.type]"
                        size="default"
                        cover
                    />
                    <span class="min-w-0 flex-1"
                        ><span class="block font-medium break-words">{{
                            row.title
                        }}</span
                        ><span class="text-xs text-muted-foreground"
                            >{{ __('stickers.entity_' + row.type) }} ·
                            {{ row.code }}</span
                        ></span
                    >
                    <DynamicIcon
                        :name="
                            selected.some(
                                (s) =>
                                    s.id === Number(row.id) &&
                                    s.type === row.type,
                            )
                                ? 'check'
                                : 'plus'
                        "
                        class="size-4 shrink-0 text-brand"
                    />
                </button>
            </div>
        </div>
        <div class="rounded-xl border bg-card p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">
                    {{ __('stickers.selected') }} ({{ selected.length }})
                </h2>
                <Button
                    v-if="selected.length"
                    variant="ghost"
                    size="sm"
                    @click="$emit('clear')"
                    >{{ __('stickers.clear_queue') }}</Button
                >
            </div>
            <p v-if="!selected.length" class="text-sm text-muted-foreground">
                {{ __('stickers.no_selection') }}
            </p>
            <div
                v-for="row in selected"
                :key="stickerKey(row)"
                class="flex items-center gap-2 border-b py-2 last:border-0"
            >
                <DynamicIcon
                    :name="stickerIcons[row.type]"
                    class="size-4 shrink-0 text-brand"
                />
                <span class="min-w-0 flex-1 text-sm"
                    ><span class="block font-medium break-words">{{
                        row.title
                    }}</span
                    ><span class="text-xs text-muted-foreground">{{
                        row.code
                    }}</span></span
                >
                <input
                    type="number"
                    min="1"
                    max="99"
                    :aria-label="__('stickers.copies') + ': ' + row.title"
                    :value="row.copies"
                    class="w-16 rounded-lg border bg-card px-2 py-1.5 text-sm"
                    @change="
                        $emit(
                            'copies',
                            row,
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <Button
                    size="icon-sm"
                    variant="ghost"
                    :aria-label="__('stickers.remove_queue') + ': ' + row.title"
                    @click="$emit('remove', row)"
                    ><DynamicIcon name="x"
                /></Button>
            </div>
        </div>
    </section>
</template>
