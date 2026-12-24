export type TranslationValues = Record<string, Record<string, string | null>>;

export type TranslationField = {
    locale: string;
    key: string;
    label: string;
    max: number;
};
