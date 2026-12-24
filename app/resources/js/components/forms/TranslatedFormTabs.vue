<script setup lang="ts">
import { toRef, useId } from 'vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import DynamicIcon from '@/components/DynamicIcon.vue';
import LanguagePicker from '@/components/LanguagePicker.vue';
import FormField from '@/components/forms/FormField.vue';
import InputField from '@/components/forms/InputField.vue';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/composables/useTranslation';
import { useTranslatedFormTabs } from './useTranslatedFormTabs';
import type { TranslationField, TranslationValues } from '@/types/translations';

const props = withDefaults(
    defineProps<{
        fields: TranslationField[];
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
    mainErrors,
    translationErrors,
    invalidLocales,
    otherInvalidLanguages,
    update,
} = useTranslatedFormTabs({
    fields: toRef(props, 'fields'),
    errors: toRef(props, 'errors'),
    translations,
    currentLocale,
    availableLocales,
});

const triggerClass =
    'flex min-w-0 flex-1 items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-muted-foreground outline-none transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50 data-[state=active]:bg-card data-[state=active]:text-brand data-[state=active]:shadow-xs';
</script>

<template>
    <TabsRoot v-if="fields.length" v-model="active" class="min-w-0 space-y-5">
        <TabsList
            :aria-label="__('common_ui.form_sections')"
            class="flex w-full gap-1 rounded-lg border border-border bg-muted/40 p-1"
        >
            <TabsTrigger
                value="main"
                type="button"
                :disabled="disabled"
                :class="triggerClass"
            >
                <DynamicIcon
                    name="sliders-horizontal"
                    class="size-4 shrink-0"
                />
                {{ __('common_ui.general') }}
                <Badge
                    v-if="mainErrors.length"
                    variant="destructive"
                    class="rounded-full px-1.5 text-xs"
                    >{{ mainErrors.length }}</Badge
                >
            </TabsTrigger>
            <TabsTrigger
                value="translations"
                type="button"
                :disabled="disabled"
                :class="triggerClass"
            >
                <DynamicIcon name="languages" class="size-4 shrink-0" />
                {{ __('common_ui.translations') }}
                <Badge
                    v-if="translationErrors.length"
                    variant="destructive"
                    class="rounded-full px-1.5 text-xs"
                    >{{ translationErrors.length }}</Badge
                >
            </TabsTrigger>
        </TabsList>
        <TabsContent value="main" class="space-y-5 outline-none">
            <slot />
        </TabsContent>
        <TabsContent value="translations" class="space-y-4 outline-none">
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
    <div v-else class="space-y-5">
        <slot />
    </div>
</template>
