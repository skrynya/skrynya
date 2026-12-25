import type { LocalizationProps } from '@/types/localization';
import type { ImageCropCopy } from '@/components/media/imageCrop';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type { InstallationSetup } from './installationApi';

export type PreviewLocale = string;

export type PresetOption = {
    value: string;
    label: string;
    icon?: string | null;
    color?: string | null;
    dependency?: { group: string; value: string };
};

export type PresetGroup = {
    key: string;
    step: string;
    label: string;
    icon: string | null;
    options: PresetOption[];
};

export type ChoiceCopy = {
    choose: string;
    search: string;
    search_placeholder: string;
    select_all: string;
    clear: string;
    empty: string;
    all_selected: string;
    remove: string;
    required: string;
};

export type PreviewCopy = {
    title: string;
    preview_notice: string;
    steps_label: string;
    stages: Record<
        string,
        {
            label: string;
            title: string;
            description: string;
            review_label?: string;
        }
    >;
    configuration_error: string;
    catalog_dependency_hint: string;
    installed_title: string;
    installed_description: string;
    validation_error: string;
    stale_error: string;
    request_error: string;
    reload: string;
    finish_setup: string;
    completed_title: string;
    completed_description: string;
    name: string;
    name_placeholder: string;
    email: string;
    password: string;
    show_password: string;
    hide_password: string;
    password_confirmation: string;
    confirmation_placeholder: string;
    organization: string;
    organization_name: string;
    organization_icon: string;
    organization_logo: string;
    organization_qr_logo: string;
    qr_logo_hint: string;
    icon_picker: IconPickerCopy;
    image_crop: ImageCropCopy;
    logo_choose: string;
    logo_remove: string;
    logo_invalid: string;
    logo_hint: string;
    logo_selected: string;
    default_organization: string;
    language: string;
    mode: string;
    manual: string;
    restore: string;
    countries: string;
    currencies: string;
    backup: string;
    backup_notice: string;
    choose_file: string;
    admin: string;
    unspecified: string;
    mode_short: string;
    restore_short: string;
    back: string;
    continue: string;
    finish: string;
    restart: string;
    login: string;
    choices: ChoiceCopy;
};

export type PreviewCatalog = {
    countries: PresetOption[];
    currencies: PresetOption[];
    groups: PresetGroup[];
};

export type OnboardingProps = {
    initialLocale: PreviewLocale;
    localization: LocalizationProps;
    steps: string[];
    setup: InstallationSetup | null;
    copy: Record<PreviewLocale, PreviewCopy>;
    catalog: Record<PreviewLocale, PreviewCatalog>;
};
