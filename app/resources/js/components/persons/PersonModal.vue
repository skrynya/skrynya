<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update } from '@/routes/persons';
import type { PersonContext, PersonRow } from '@/types/persons';

const props = defineProps<{ context: PersonContext; row: PersonRow | null }>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const url = computed(() =>
    props.row
        ? update.url({
              organization: props.context.organization.id,
              person: props.row.id,
          })
        : store.url(props.context.organization.id),
);
</script>

<template>
    <SchemaFormDialog
        v-if="row ? context.canEdit && row.edit : context.canCreate"
        v-model:open="open"
        :schema="context.formSchemas[mode]"
        :mode="mode"
        :initial-values="
            row?.edit ?? {
                first_name: '',
                last_name: '',
                middle_name: null,
                image: null,
            }
        "
        :initial-translations="row?.editTranslations ?? {}"
        :translation-fields="context.translationFields"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__(row ? 'person.edit' : 'person.create')"
        :description="row?.name ?? context.organization.name"
        icon="user-round"
        :logo-copy="context.logoCopy"
        :media-previews="{ image: row?.image ?? null }"
        :only-changed="!!row"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="person"
    />
</template>
