import { computed, ref, watch, type Ref } from 'vue';
import type { TranslationField, TranslationValues } from '@/types/translations';

type Locale = { code: string; label: string };
export type FormTabGroup = { key: string; errorKeys: string[] };
export const groupTabId = (key: string) => 'group:' + key;

type Options = {
    groups: Readonly<Ref<FormTabGroup[]>>;
    fields: Readonly<Ref<TranslationField[]>>;
    errors: Readonly<Ref<Record<string, string>>>;
    translations: Ref<TranslationValues>;
    currentLocale: Readonly<Ref<string>>;
    availableLocales: Readonly<Ref<Locale[]>>;
};

export function useTranslatedFormTabs(options: Options) {
    const firstTab = computed(() =>
        options.groups.value[0]
            ? groupTabId(options.groups.value[0].key)
            : options.fields.value.length
              ? 'translations'
              : groupTabId('general'),
    );
    const active = ref(firstTab.value);
    const tabErrors = computed(() => {
        const counts: Record<string, string[]> = Object.fromEntries(
            options.groups.value.map(({ key }) => [groupTabId(key), []]),
        );
        for (const key of Object.keys(options.errors.value)) {
            if (key === 'translations' || key.startsWith('translations.'))
                continue;
            const group = options.groups.value.find(({ errorKeys }) =>
                errorKeys.some(
                    (field) => key === field || key.startsWith(field + '.'),
                ),
            );
            counts[group ? groupTabId(group.key) : firstTab.value]?.push(key);
        }
        return counts;
    });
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
        if (!codes.length && active.value === 'translations')
            active.value = firstTab.value;
    });

    watch([options.groups, supportedLocales], () => {
        if (active.value === 'translations' && supportedLocales.value.length)
            return;
        if (
            !options.groups.value.some(
                ({ key }) => groupTabId(key) === active.value,
            )
        ) {
            active.value = firstTab.value;
        }
    });

    watch(
        options.errors,
        () => {
            const invalidGroup = options.groups.value.find(
                ({ key }) => tabErrors.value[groupTabId(key)]?.length,
            );
            if (invalidGroup) {
                active.value = groupTabId(invalidGroup.key);
            } else if (
                supportedLocales.value.length &&
                translationErrors.value.length
            ) {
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
        tabErrors,
        translationErrors,
        invalidLocales,
        otherInvalidLanguages,
        update,
    };
}
