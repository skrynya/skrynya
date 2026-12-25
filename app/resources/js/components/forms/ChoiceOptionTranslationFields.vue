<script setup lang="ts">
import InputField from './InputField.vue';
import type { ChoiceOption } from '@/types/form-schema';

const props = defineProps<{
    id: string;
    label: string;
    locale: string;
    errors: Record<string, string>;
    disabled?: boolean;
}>();
const rows = defineModel<ChoiceOption[]>({ required: true });
function update(index: number, value: string | number) {
    rows.value = rows.value.map((row, i) =>
        i === index
            ? {
                  ...row,
                  translations: {
                      ...row.translations,
                      [props.locale]: String(value) || null,
                  },
              }
            : row,
    );
}
</script>
<template>
    <fieldset
        v-if="rows.some((row) => row.value.trim())"
        class="min-w-0 space-y-4 border-t border-border pt-4"
        :disabled="disabled"
    >
        <legend class="sr-only">{{ label }}</legend>
        <p class="text-sm font-medium text-card-foreground">{{ label }}</p>
        <template v-for="(row, i) in rows" :key="i">
            <InputField
                v-if="row.value.trim()"
                :id="id + '-' + locale + '-' + i"
                :label="row.value"
                :model-value="row.translations[locale] ?? ''"
                :error="errors[i + '.translations.' + locale]"
                :disabled="disabled"
                maxlength="255"
                @update:model-value="update(i, $event)"
            />
        </template>
    </fieldset>
</template>
