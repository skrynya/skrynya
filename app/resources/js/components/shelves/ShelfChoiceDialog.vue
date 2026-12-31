<script setup lang="ts">
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSearchDropdown from '@/components/forms/SchemaSearchDropdown.vue';
import { useForm } from '@inertiajs/vue3';
import { addContainer } from '@/routes/equipments/shelves';
import { __ } from '@/composables/useTranslation';
import type { ShelfRoute } from '@/types/shelves';
import { useShelfChoices } from './useShelfChoices';
const props = defineProps<{
    target: ShelfRoute;
    kind: 'item' | 'container';
    shelfName: string;
}>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ item: [row: { id: number; name: string }] }>();
const { search, options, selected, loading, failed, choose } = useShelfChoices(
    props,
    open,
);
const form = useForm({ container_id: null as number | null });
function submit() {
    if (!selected.value || form.processing || loading.value) return;
    const id = Number(selected.value.value);
    if (!Number.isSafeInteger(id) || id <= 0) return;
    if (props.kind === 'item') {
        open.value = false;
        emit('item', { id, name: selected.value.label });
        return;
    }
    form.container_id = id;
    form.post(addContainer.url(props.target), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="
            __(
                kind === 'item'
                    ? 'equipment.add_shelf_item'
                    : 'equipment.add_shelf_container',
            )
        "
        :description="shelfName"
        :icon="kind === 'item' ? 'package' : 'box'"
        :cancel-label="__('access.cancel')"
        :submit-label="__(kind === 'item' ? 'common_ui.choose' : 'access.save')"
        :busy="form.processing"
        :submit-disabled="!selected || loading"
        @submit="submit"
    >
        <SchemaSearchDropdown
            id="shelf-content-picker"
            v-model:search="search"
            :options="options"
            :fallback="kind === 'item' ? 'package' : 'box'"
            :selected-option="selected ?? undefined"
            :placeholder="__('common_ui.choose')"
            :disabled="form.processing"
            single
            @choose="choose"
        />
        <p v-if="loading" class="text-sm text-muted-foreground">
            {{ __('common_ui.loading') }}
        </p>
        <p v-else-if="failed" class="text-sm text-error-text">
            {{ __('common_ui.error') }}
        </p>
        <p
            v-else-if="!options.length && !selected"
            class="text-sm text-muted-foreground"
        >
            {{ __('equipment.no_contents') }}
        </p>
        <p v-if="kind === 'container'" class="text-xs text-muted-foreground">
            {{ __('equipment.shelf_container_hint') }}
        </p>
        <p
            v-for="(error, key) in form.errors"
            :key="key"
            role="alert"
            class="text-sm text-error-text"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
