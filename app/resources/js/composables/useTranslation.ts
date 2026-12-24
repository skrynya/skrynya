import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type Replacements = Record<string, string | number>;

export function getCurrentLocale(): string {
    return usePage().props.localization.locale;
}

export function replacePlaceholders(
    message: string,
    values: Replacements,
): string {
    return message.replace(/:([a-zA-Z0-9_]+)/g, (token, key: string) => {
        if (Object.hasOwn(values, key)) return String(values[key]);
        const lower = key.toLowerCase();
        if (!Object.hasOwn(values, lower)) return token;
        const value = String(values[lower]);
        return key === key.toUpperCase()
            ? value.toUpperCase()
            : value.charAt(0).toUpperCase() + value.slice(1);
    });
}

export function trans(key: string, replacements: Replacements = {}): string {
    return replacePlaceholders(
        usePage().props.translations?.[key] ?? key,
        replacements,
    );
}

export const __ = trans;

export function useTranslation() {
    const page = usePage();
    return {
        __,
        trans,
        currentLocale: computed(() => page.props.localization.locale),
        availableLocales: computed(() => page.props.localization.available),
    };
}
