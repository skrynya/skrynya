import { computed, ref, watch, type Ref } from 'vue';
import type { TranslationField, TranslationValues } from '@/types/translations';

type Locale = { code: string; label: string };
type Options = {
    fields: Readonly<Ref<TranslationField[]>>;
    errors: Readonly<Ref<Record<string, string>>>;
    translations: Ref<TranslationValues>;
    currentLocale: Readonly<Ref<string>>;
    availableLocales: Readonly<Ref<Locale[]>>;
};

export function useTranslatedFormTabs(options: Options) {
    const active = ref('main');
    const supportedLocales = computed(() => [
        ...new Set(options.fields.value.map(({ locale }) => locale)),
    ]);
    const preferredLocale = (codes: string[]) =>
        codes.includes(options.currentLocale.value)
            ? options.currentLocale.value
            : (codes[0] ?? '');
    const locale = ref(preferredLocale(supportedLocales.value));
    const fieldsForLocale = computed(() =>
        options.fields.value.filter((field) => field.locale === locale.value),
    );

    const errorGroups = computed(() => {
        const main: string[] = [];
        const translations: string[] = [];
        const invalid = new Set<string>();
        for (const key of Object.keys(options.errors.value)) {
            if (key === 'translations' || key.startsWith('translations.')) {
                translations.push(key);
                const code = key.split('.')[1];
                if (code) invalid.add(code);
            } else {
                main.push(key);
            }
        }
        return { main, translations, invalid };
    });
    const mainErrors = computed(() => errorGroups.value.main);
    const translationErrors = computed(() => errorGroups.value.translations);
    const invalidLocales = computed(() =>
        supportedLocales.value.filter((code) =>
            errorGroups.value.invalid.has(code),
        ),
    );
    const otherInvalidLanguages = computed(() =>
        options.availableLocales.value
            .filter(
                ({ code }) =>
                    code !== locale.value &&
                    invalidLocales.value.includes(code),
            )
            .map(({ label }) => label),
    );

    watch(supportedLocales, (codes) => {
        if (!codes.includes(locale.value))
            locale.value = preferredLocale(codes);
        if (!codes.length) active.value = 'main';
    });

    watch(
        options.errors,
        () => {
            if (!supportedLocales.value.length) return;
            if (mainErrors.value.length) {
                active.value = 'main';
            } else if (translationErrors.value.length) {
                active.value = 'translations';
                if (invalidLocales.value[0])
                    locale.value = invalidLocales.value[0];
            }
        },
        { deep: true, immediate: true },
    );

    function update(field: TranslationField, value: string | number) {
        options.translations.value = {
            ...options.translations.value,
            [field.locale]: {
                ...options.translations.value[field.locale],
                [field.key]: String(value),
            },
        };
    }

    return {
        active,
        locale,
        supportedLocales,
        fieldsForLocale,
        mainErrors,
        translationErrors,
        invalidLocales,
        otherInvalidLanguages,
        update,
    };
}
