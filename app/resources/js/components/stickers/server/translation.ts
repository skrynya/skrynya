// Isolated translation context for the one-shot server-side print process.
let locale = 'en';
let messages: Record<string, string> = {};
export function configurePrintTranslation(
    language: string,
    translations: Record<string, string>,
) {
    locale = language;
    messages = translations;
}
export function getCurrentLocale(): string {
    return locale;
}
export function __(
    key: string,
    replacements: Record<string, string | number> = {},
): string {
    return (messages[key] ?? key).replace(
        /:([a-zA-Z0-9_]+)/g,
        (token, name: string) => {
            if (Object.hasOwn(replacements, name))
                return String(replacements[name]);
            const lower = name.toLowerCase();
            if (!Object.hasOwn(replacements, lower)) return token;
            const value = String(replacements[lower]);
            return name === name.toUpperCase()
                ? value.toUpperCase()
                : value.charAt(0).toUpperCase() + value.slice(1);
        },
    );
}
