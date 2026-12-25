import { describe, expect, it } from 'vite-plus/test';
import { effectScope, nextTick, ref } from 'vue';
import { useTranslatedFormTabs } from '@/components/forms/useTranslatedFormTabs';
import type { TranslationField, TranslationValues } from '@/types/translations';

const en = { locale: 'en', key: 'name', label: 'Name', max: 100 };
const uk = { locale: 'uk', key: 'name', label: 'Назва', max: 100 };

function setup(initialErrors: Record<string, string> = {}) {
    const groups = ref([
        { key: 'general', errorKeys: ['name', 'values.name'] },
        { key: 'appearance', errorKeys: ['values.image', 'values.icon'] },
    ]);
    const scope = effectScope();
    const fields = ref<TranslationField[]>([
        en,
        uk,
        { ...uk, key: 'description' },
    ]);
    const errors = ref(initialErrors);
    const translations = ref<TranslationValues>({
        en: { name: 'Old', description: 'Keep' },
        uk: { name: null },
    });
    const currentLocale = ref('uk');
    const availableLocales = ref([
        { code: 'en', label: 'English' },
        { code: 'uk', label: 'Українська' },
    ]);
    const tabs = scope.run(() =>
        useTranslatedFormTabs({
            fields,
            groups,
            errors,
            translations,
            currentLocale,
            availableLocales,
        }),
    )!;
    return { scope, fields, errors, translations, currentLocale, tabs };
}

describe('translated form tabs', () => {
    it('picks the current supported locale and preserves other translations when editing', () => {
        const { scope, tabs, translations } = setup();
        expect(tabs.locale.value).toBe('uk');
        expect(tabs.supportedLocales.value).toEqual(['en', 'uk']);
        expect(tabs.fieldsForLocale.value.map(({ key }) => key)).toEqual([
            'name',
            'description',
        ]);
        tabs.update(uk, 42);
        expect(translations.value).toEqual({
            en: { name: 'Old', description: 'Keep' },
            uk: { name: '42' },
        });
        scope.stop();
    });

    it('switches to the first invalid language and reports other invalid languages', async () => {
        const { scope, tabs, errors } = setup();
        errors.value = {
            'translations.uk.name': 'invalid',
            'translations.en.name': 'required',
            'translations.en-US.name': 'unknown',
        };
        await nextTick();
        expect(tabs.active.value).toBe('translations');
        expect(tabs.locale.value).toBe('en');
        expect(tabs.invalidLocales.value).toEqual(['en', 'uk']);
        expect(tabs.otherInvalidLanguages.value).toEqual(['Українська']);
        errors.value = { name: 'required', 'translations.uk.name': 'invalid' };
        await nextTick();
        expect(tabs.active.value).toBe('group:general');
        expect(tabs.mainErrors.value).toEqual(['name']);
        expect(tabs.translationErrors.value).toEqual(['translations.uk.name']);
        scope.stop();
    });

    it('opens the invalid field group and retains counts for other tabs', async () => {
        const { scope, tabs, errors, fields } = setup();
        errors.value = {
            'values.image': 'invalid',
            'values.icon': 'required',
            'translations.uk.name': 'invalid',
        };
        await nextTick();
        expect(tabs.active.value).toBe('group:appearance');
        expect(tabs.tabErrors.value['group:appearance']).toEqual([
            'values.image',
            'values.icon',
        ]);
        expect(tabs.translationErrors.value).toEqual(['translations.uk.name']);
        fields.value = [];
        await nextTick();
        expect(tabs.active.value).toBe('group:appearance');
        errors.value = { 'values.name': 'required', 'values.image': 'invalid' };
        await nextTick();
        expect(tabs.active.value).toBe('group:general');
        scope.stop();
    });

    it('recovers when supported fields change or are removed', async () => {
        const { scope, tabs, fields } = setup({
            'translations.uk.name': 'invalid',
        });
        expect(tabs.active.value).toBe('translations');
        fields.value = [en];
        await nextTick();
        expect(tabs.locale.value).toBe('en');
        fields.value = [];
        await nextTick();
        expect(tabs.active.value).toBe('group:general');
        expect(tabs.locale.value).toBe('');
        scope.stop();
    });
});
