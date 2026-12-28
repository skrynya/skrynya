<script setup lang="ts">
import { computed } from 'vue';
import SchemaMultiSelectField from '@/components/forms/SchemaMultiSelectField.vue';
import { __ } from '@/composables/useTranslation';
import { draftIdentities, updateDraftIdentities } from './draftLineState';
import type { DraftLine, DraftRow } from '@/types/containers';
import type { SchemaField } from '@/types/form-schema';

const props = defineProps<{ row: DraftRow; busy: boolean; error?: string }>();
const line = defineModel<DraftLine>({ required: true });
const choices = computed<SchemaField>(() => ({
    key: 'identities',
    component: 'multi-select',
    label: __(props.row.tracked ? 'container.instances' : 'container.serials'),
    order: 0,
    required: true,
    readOnly: false,
    disabled: false,
    translatable: false,
    group: 'general',
    placeholder: null,
    description: null,
    props: {
        searchable: true,
        optionAvatarFallback: props.row.tracked ? 'boxes' : 'hash',
    },
    options: props.row.choices.map((choice) => ({
        value: choice.id,
        label: choice.label,
        disabled: false,
    })),
}));
const identities = computed({
    get: () => draftIdentities(props.row, line.value),
    set: (next: (string | number)[]) => {
        line.value = updateDraftIdentities(props.row, line.value, next);
    },
});
</script>
<template>
    <SchemaMultiSelectField
        :id="'container-draft-' + row.id"
        :model-value="identities"
        :error="error"
        :field="choices"
        :disabled="busy"
        @update:model-value="identities = $event"
    />
    <p class="text-xs text-muted-foreground" role="status">
        {{
            __(
                row.tracked
                    ? 'container.selected_instance_count'
                    : 'container.selected_serial_count',
                { count: identities.length },
            )
        }}
    </p>
</template>
