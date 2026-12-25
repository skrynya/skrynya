<script setup lang="ts">
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store } from '@/routes/locations/floors';
import type { TranslationField } from '@/types/translations';
import type { FormSchema } from '@/types/form-schema';
import type { LocationRow } from '@/types/locations';

defineProps<{
    location: LocationRow;
    schema: FormSchema | null;
    translationFields: TranslationField[];
}>();
const open = defineModel<boolean>('open', { required: true });
</script>
<template>
    <SchemaFormDialog
        v-model:open="open"
        :schema="schema"
        :translation-fields="translationFields"
        mode="create"
        :initial-values="{
            floor_number: '',
            display_label: '',
            image: null,
            image_header: null,
        }"
        :logo-copy="{
            choose: __('location.choose_image'),
            remove: __('location.remove_image'),
            invalid: __('location.invalid_image'),
        }"
        :url="
            store.url({
                organization: location.organizationId,
                location: location.id,
            })
        "
        method="post"
        :title="__('location.add_floor')"
        :description="location.name"
        icon="layers"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        action-icon="plus"
        id-prefix="location-floor"
    />
</template>
