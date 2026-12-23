export type LocaleOption = {
    code: string;
    label: string;
    flag: string | null;
};

export type LocalizationProps = {
    locale: string;
    available: LocaleOption[];
};
