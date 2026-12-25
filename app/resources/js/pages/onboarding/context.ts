import { inject, provide } from 'vue';
import type { ComputedRef, InjectionKey, Ref } from 'vue';
import type { InstallationPreview, InstallationSetup } from './installationApi';
import type { PreviewCatalog, PreviewCopy, PreviewLocale } from './types';

export type OnboardingState = {
    locale: PreviewLocale;
    account: {
        name: string;
        email: string;
        password: string;
        password_confirmation: string;
    };
    organization: string;
    organizationIcon: string;
    organizationLogo: string;
    organizationQrLogo: string;
    logoPending: boolean;
    qrLogoPending: boolean;
    selectedCountries: string[];
    selectedCurrencies: string[];
    catalogSelections: Record<string, string[]>;
    mode: 'manual' | 'restore';
};

export type ReviewRow = {
    key: string;
    label: string;
    value: string | number;
    breakAll?: boolean;
    plain?: boolean;
    icon?: string;
    image?: string;
};

export type ReviewSection = {
    key: string;
    label: string;
    icon: string;
    rows: ReviewRow[];
};

type OnboardingContext = {
    state: OnboardingState;
    copy: ComputedRef<PreviewCopy>;
    catalog: ComputedRef<PreviewCatalog>;
    currentStepKey: ComputedRef<string | undefined>;
    setup: ComputedRef<InstallationSetup | null>;
    busy: Ref<boolean>;
    reviewSections: ComputedRef<ReviewSection[]>;
};

const key: InjectionKey<OnboardingContext> = Symbol('onboarding');

export function provideOnboardingContext(context: OnboardingContext): void {
    provide(key, context);
}

export function useOnboardingContext(): OnboardingContext {
    const context = inject(key);
    if (!context)
        throw new Error('Onboarding step must be rendered inside its wizard.');
    return context;
}
