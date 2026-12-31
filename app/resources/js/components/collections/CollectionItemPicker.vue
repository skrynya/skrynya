<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { __ } from '@/composables/useTranslation';
import { add } from '@/routes/item-collections';
import { useCollectionPicker } from './useCollectionPicker';
const props = defineProps<{ organization: number; collection: number }>();
const open = defineModel<boolean>('open', { required: true });
const { query, page, lastPage, rows, selected, busy, failed, toggle, retry } =
    useCollectionPicker(open, () => props);
const form = useForm({ item_ids: [] as number[] });
watch(open, () => form.resetAndClearErrors());
const selectedIds = computed(() => new Set(selected.value.map(({ id }) => id)));
function submit() {
    form.item_ids = [...selectedIds.value];
    form.post(add.url(props), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.resetAndClearErrors();
        },
    });
}
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="__('collection.add_items')"
        :description="__('collection.pick_items')"
        icon="plus"
        :cancel-label="__('access.cancel')"
        :submit-label="__('collection.add_items')"
        :submit-disabled="!selected.length"
        :busy="form.processing"
        wide
        @submit="submit"
    >
        <Input
            v-model="query"
            type="search"
            :aria-label="__('access.search')"
            :placeholder="__('access.search')"
            @keydown.enter.prevent
        />
        <div
            class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            <span>{{
                __('collection.selected', { count: selected.length })
            }}</span
            ><Button
                v-if="selected.length"
                type="button"
                variant="ghost"
                size="sm"
                @click="selected = []"
                >{{ __('collection.clear_selection') }}</Button
            >
        </div>
        <div
            v-if="selected.length"
            class="flex max-h-24 flex-wrap gap-1 overflow-y-auto"
        >
            <Button
                v-for="row in selected"
                :key="row.id"
                type="button"
                variant="outline"
                size="sm"
                class="max-w-full"
                @click="toggle(row)"
                ><span class="max-w-40 truncate">{{ row.name }}</span
                ><DynamicIcon name="x" class="size-3"
            /></Button>
        </div>
        <div v-if="busy" class="text-sm text-muted-foreground" role="status">
            {{ __('global_search.loading') }}
        </div>
        <Button
            v-else-if="failed"
            type="button"
            variant="outline"
            @click="retry"
            >{{ __('collection.load_failed') }}</Button
        >
        <p v-else-if="!rows.length" class="text-sm text-muted-foreground">
            {{ __('collection.no_choices') }}
        </p>
        <div v-else class="max-h-64 space-y-1 overflow-y-auto">
            <button
                v-for="row in rows"
                :key="row.id"
                type="button"
                :aria-pressed="selectedIds.has(row.id)"
                :disabled="!selectedIds.has(row.id) && selected.length === 100"
                class="flex w-full items-center gap-3 rounded-lg border border-border p-2 text-left aria-pressed:bg-brand-tint/10"
                @click="toggle(row)"
            >
                <WorkspaceAvatar
                    :image="row.image"
                    :icon="row.icon"
                    fallback="package"
                    size="default"
                />
                <span class="min-w-0 flex-1 text-sm break-words">{{
                    row.name
                }}</span>
                <DynamicIcon
                    :name="selectedIds.has(row.id) ? 'square-check' : 'square'"
                    class="size-5 shrink-0"
                />
            </button>
        </div>
        <div
            v-if="lastPage > 1"
            class="flex items-center justify-between text-sm"
        >
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="page <= 1 || busy"
                @click="page--"
                >{{ __('access.previous') }}</Button
            ><span>{{ page }} / {{ lastPage }}</span>
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="page >= lastPage || busy"
                @click="page++"
                >{{ __('access.next') }}</Button
            >
        </div>
        <p
            v-for="(error, key) in form.errors"
            :key="key"
            class="text-sm text-error-text"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
