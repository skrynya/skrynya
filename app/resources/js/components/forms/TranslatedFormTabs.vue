<script setup lang="ts">
import { computed, toRef, useId } from 'vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import DynamicIcon from '@/components/DynamicIcon.vue';
import SectionNavigationDropdown from '@/components/directory/SectionNavigationDropdown.vue';
import LanguagePicker from '@/components/LanguagePicker.vue';
import FormField from '@/components/forms/FormField.vue';
import InputField from '@/components/forms/InputField.vue';
import { Badge } from '@/components/ui/badge';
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
    return key === 'appearance' ? 'palette' : 'sliders-horizontal';
}

const sections = computed<SectionNavigationOption[]>(() => [
    ...props.groups.map(({ key }) => ({
        key: groupTabId(key),
        label: groupLabel(key),
        icon: groupIcon(key),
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

const triggerClass =
    'flex min-w-max flex-1 items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-muted-foreground outline-none transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50 data-[state=active]:bg-card data-[state=active]:text-brand data-[state=active]:shadow-xs';
</script>

<template>
    <TabsRoot
        v-if="groups.length > 1 || fields.length"
        v-model="active"
        :unmount-on-hide="false"
        class="@container w-full min-w-0 space-y-5"
    >
        <div class="@min-[28rem]:hidden">
            <SectionNavigationDropdown
                :entries="sections"
                :active="active"
                :label="__('common_ui.form_sections')"
                :disabled="disabled"
                count-variant="destructive"
                @select="active = $event"
            />
        </div>
        <TabsList
            :aria-label="__('common_ui.form_sections')"
            class="hidden w-full flex-wrap gap-1 rounded-lg border border-border bg-muted/40 p-1 @min-[28rem]:flex"
        >
            <TabsTrigger
                v-for="section in sections"
                :key="section.key"
                :value="section.key"
                type="button"
                :disabled="disabled"
                :class="triggerClass"
            >
                <DynamicIcon :name="section.icon" class="size-4 shrink-0" />
                {{ section.label }}
                <Badge
                    v-if="section.count != null"
                    variant="destructive"
                    class="rounded-full px-1.5 text-xs"
                    >{{ section.count }}</Badge
                >
            </TabsTrigger>
        </TabsList>
        <TabsContent
            v-for="group in groups"
            :key="group.key"
            :value="groupTabId(group.key)"
            class="outline-none"
        >
            <fieldset
                :disabled="active !== groupTabId(group.key)"
                class="min-w-0 space-y-5"
            >
                <slot :group="group" />
            </fieldset>
        </TabsContent>
        <TabsContent
            v-if="fields.length"
            value="translations"
            class="space-y-4 outline-none"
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
                class="text-xs text-destructive"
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
        </TabsContent>
    </TabsRoot>
    <div v-else-if="groups[0]" class="space-y-5">
        <slot :group="groups[0]" />
    </div>
</template>
