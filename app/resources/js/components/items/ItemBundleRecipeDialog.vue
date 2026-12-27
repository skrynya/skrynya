<script setup lang="ts">
import { computed } from 'vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSearchDropdown from '@/components/forms/SchemaSearchDropdown.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import { __ } from '@/composables/useTranslation';
import type { BundleDetail, BundleMode } from '@/types/items';
import type { SchemaField } from '@/types/form-schema';
import { useBundleRecipeEditor } from './useBundleRecipeEditor';
import ItemBundleRecipeLine from './ItemBundleRecipeLine.vue';

const props = defineProps<{
    organizationId: number;
    itemId: number;
    itemName: string;
    bundle: BundleDetail;
    allowed: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const {
    recipe,
    names,
    recipeErrors,
    search,
    loading,
    searchError,
    options,
    add,
    remove,
    submit,
} = useBundleRecipeEditor(props, open);
const modeField = computed<SchemaField>(() => ({
    key: 'mode',
    component: 'select',
    label: __('item.bundle_mode'),
    order: 0,
    required: true,
    readOnly: false,
    disabled: false,
    translatable: false,
    group: 'general',
    placeholder: null,
    description: null,
    props: {
        optionAvatarFallback: 'boxes',
        optionAvatars: [
            { value: 'virtual', icon: 'layers' },
            { value: 'physical', icon: 'package' },
        ],
    },
    options: [
        { value: 'virtual', label: __('item.bundle_virtual'), disabled: false },
        {
            value: 'physical',
            label: __('item.bundle_physical'),
            disabled: false,
        },
    ],
}));
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="__('item.bundle_edit')"
        :description="itemName"
        icon="boxes"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :busy="recipe.processing"
        :submit-disabled="!allowed"
        @submit="submit"
    >
        <SchemaSelectField
            id="bundle-mode"
            :field="modeField"
            :model-value="recipe.mode"
            @update:model-value="recipe.mode = $event as BundleMode"
            :error="recipeErrors.mode"
        />
        <div class="space-y-3">
            <label class="text-sm font-medium">{{
                __('item.bundle_components')
            }}</label
            ><SchemaSearchDropdown
                id="bundle-picker"
                v-model:search="search"
                :options="options"
                fallback="package"
                single
                :placeholder="__('item.bundle_add_component')"
                :disabled="recipe.processing || !allowed"
                @choose="add"
            />
            <p v-if="loading" class="text-xs text-muted-foreground">
                {{ __('common_ui.loading') }}
            </p>
            <p v-if="searchError" class="text-xs text-error-text">
                {{ __('common_ui.error') }}
            </p>
            <ItemBundleRecipeLine
                v-for="(line, index) in recipe.components"
                :key="line.item_id"
                v-model="line.quantity"
                :item-id="line.item_id"
                :name="names[line.item_id] ?? String(line.item_id)"
                :error="recipeErrors['components.' + index + '.quantity']"
                :disabled="recipe.processing || !allowed"
                @remove="remove(line.item_id)"
            />
        </div>
        <p
            v-for="(error, key) in recipeErrors"
            :key="key"
            class="text-sm text-error-text"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
