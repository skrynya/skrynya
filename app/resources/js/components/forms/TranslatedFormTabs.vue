<script setup lang="ts">
import { computed, toRef, useId } from 'vue';
import SectionNavigationDropdown from '@/components/directory/SectionNavigationDropdown.vue';
import LanguagePicker from '@/components/LanguagePicker.vue';
import FormField from '@/components/forms/FormField.vue';
import InputField from '@/components/forms/InputField.vue';
import { useTranslation } from '@/composables/useTranslation';
import { groupTabId, useTranslatedFormTabs } from './useTranslatedFormTabs';
import type { SchemaField } from '@/types/form-schema';
import type { SectionNavigationOption } from '@/types/ui';
import type { FormTabGroup } from './useTranslatedFormTabs';
import type { TranslationField, TranslationValues } from '@/types/translations';

const props = withDefaults(
    defineProps<{
        fields: TranslationField[];
        groups: (FormTabGroup & { fields: SchemaField[] })[];
        errors?: Record<string, string>;
        disabled?: boolean;
    }>(),
    { errors: () => ({}), disabled: false },
);

const translations = defineModel<TranslationValues>('translations', {
    required: true,
});
const { __, currentLocale, availableLocales } = useTranslation();
const id = useId();
const {
    active,
    locale,
    supportedLocales,
    fieldsForLocale,
    tabErrors,
    translationErrors,
    invalidLocales,
    otherInvalidLanguages,
    update,
} = useTranslatedFormTabs({
    fields: toRef(props, 'fields'),
    groups: toRef(props, 'groups'),
    errors: toRef(props, 'errors'),
    translations,
    currentLocale,
    availableLocales,
});

function groupLabel(key: string) {
    const translationKey = 'common_ui.' + key;
    const label = __(translationKey);
    return label === translationKey ? key : label;
}

function groupIcon(key: string) {
    if (key === 'appearance' || key === 'theme') return 'palette';
    if (key === 'dimensions') return 'ruler';
    if (key === 'configuration') return 'settings';
    if (key === 'scope') return 'target';
    if (key === 'identifiers') return 'scan-barcode';
    if (key === 'taxonomy') return 'folder-tree';
    if (key === 'attributes') return 'list-checks';
    return 'sliders-horizontal';
}

const sections = computed<SectionNavigationOption[]>(() => [
    ...props.groups.map(({ key, fields }) => ({
        key: groupTabId(key),
        label: groupLabel(key),
        icon: groupIcon(key),
        requiredHint: fields.some(
            (field) => field.required && !field.readOnly && !field.disabled,
        )
            ? __('common_ui.section_required_fields')
            : undefined,
        count: tabErrors.value[groupTabId(key)]?.length || null,
    })),
    ...(props.fields.length
        ? [
              {
                  key: 'translations',
                  label: __('common_ui.translations'),
                  icon: 'languages',
                  count: translationErrors.value.length || null,
              },
          ]
        : []),
]);
</script>

<template>
    <div v-if="sections.length" class="w-full min-w-0 space-y-5">
        <SectionNavigationDropdown
            v-if="sections.length > 1"
            :entries="sections"
            :active="active"
            :label="__('common_ui.form_sections')"
            :disabled="disabled"
            count-variant="error"
            @select="active = $event"
        />
        <fieldset
            v-for="group in groups"
            v-show="active === groupTabId(group.key)"
            :key="group.key"
            :aria-label="groupLabel(group.key)"
            :disabled="disabled || active !== groupTabId(group.key)"
            class="min-w-0 space-y-5"
        >
            <slot :group="group" />
        </fieldset>
        <fieldset
            v-if="fields.length"
            v-show="active === 'translations'"
            :aria-label="__('common_ui.translations')"
            :disabled="disabled || active !== 'translations'"
            class="min-w-0 space-y-4"
        >
            <FormField
                :id="id + '-locale'"
                :label="__('common_ui.translation_language')"
            >
                <LanguagePicker
                    v-model="locale"
                    :id="id + '-locale'"
                    :label="__('common_ui.translation_language')"
                    :allowed-locales="supportedLocales"
                    :invalid-locales="invalidLocales"
                    :disabled="disabled"
                />
            </FormField>
            <p
                v-if="otherInvalidLanguages.length"
                class="text-xs text-error-text"
                role="status"
            >
                {{
                    __('common_ui.translation_errors', {
                        languages: otherInvalidLanguages.join(', '),
                    })
                }}
            </p>
            <InputField
                v-for="field in fieldsForLocale"
                :key="field.locale + '-' + field.key"
                :id="id + '-' + field.locale + '-' + field.key"
                :label="field.label"
                :model-value="translations[field.locale]?.[field.key] ?? ''"
                :error="
                    errors['translations.' + field.locale + '.' + field.key]
                "
                :maxlength="field.max"
                :disabled="disabled"
                @update:model-value="update(field, $event)"
            />
            <slot name="translation-extra" :locale="locale" />
        </fieldset>
    </div>
</template>
