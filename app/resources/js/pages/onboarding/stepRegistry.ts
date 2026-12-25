import type { Component } from 'vue';
import type { LocaleOption } from '@/types/localization';
import type { OnboardingState, ReviewRow } from './context';
import type { InstallationPreview } from './installationApi';
import type { PreviewCopy, PreviewCatalog } from './types';
import CatalogStep from './steps/CatalogStep.vue';
import AccountStep from './steps/AccountStep.vue';
import OrganizationStep from './steps/OrganizationStep.vue';
import ReviewStep from './steps/ReviewStep.vue';

export type StepDefinition = {
    component: Component;
    icon: string;
    payload?: (state: OnboardingState, catalog: PreviewCatalog) => object;
    reviewRows?: (
        state: OnboardingState,
        copy: PreviewCopy,
        preview: InstallationPreview | null,
        locales: readonly LocaleOption[],
        catalog: PreviewCatalog,
    ) => ReviewRow[];
};

function presetStep(
    key: string,
    icon: string,
    reference = false,
): StepDefinition {
    return {
        component: CatalogStep,
        icon,
        payload: (state, catalog) => ({
            ...(reference
                ? {
                      reference: {
                          countries: state.selectedCountries,
                          currencies: state.selectedCurrencies,
                      },
                  }
                : {}),
            presets: Object.fromEntries(
                catalog.groups
                    .filter((group) => group.step === key)
                    .map((group) => [
                        group.key,
                        [...(state.catalogSelections[group.key] ?? [])],
                    ]),
            ),
        }),
        reviewRows: (state, copy, preview, _locales, catalog) => {
            if (state.mode !== 'manual')
                return reference
                    ? [
                          {
                              key: 'restore',
                              label: copy.mode_short,
                              value: copy.restore_short,
                              plain: true,
                          },
                      ]
                    : [];
            const summary = preview?.summary[key];
            return [
                ...(reference
                    ? [
                          {
                              key: 'countries',
                              label: copy.countries,
                              value:
                                  summary?.countries ??
                                  state.selectedCountries.length,
                          },
                          {
                              key: 'currencies',
                              label: copy.currencies,
                              value:
                                  summary?.currencies ??
                                  state.selectedCurrencies.length,
                          },
                      ]
                    : []),
                ...catalog.groups
                    .filter((group) => group.step === key)
                    .map((group) => ({
                        key: 'catalog-' + group.key,
                        label: group.label,
                        value:
                            summary?.presets?.find(
                                (preset) => preset.group === group.key,
                            )?.count ??
                            state.catalogSelections[group.key]?.length ??
                            0,
                    })),
            ];
        },
    };
}

// Laravel supplies the ordered data step IDs. This registry supplies their UI
// and payload adapters; review is always the final, client-only step.
export const stepRegistry: Readonly<Record<string, StepDefinition>> = {
    account: {
        component: AccountStep,
        icon: 'user-round',
        payload: (state) => ({ ...state.account }),
        reviewRows: (state, copy) => [
            {
                key: 'account-name',
                label: copy.admin,
                value: state.account.name || copy.unspecified,
                breakAll: true,
            },
            {
                key: 'account-email',
                label: copy.email,
                value: state.account.email || copy.unspecified,
                breakAll: true,
            },
        ],
    },
    organization: {
        component: OrganizationStep,
        icon: 'building-2',
        payload: (state) => ({
            name: state.organization,
            locale: state.locale,
            icon: state.organizationIcon || null,
            logo: state.organizationLogo || null,
            qr_logo: state.organizationQrLogo || null,
        }),
        reviewRows: (state, copy, _preview, locales) => [
            {
                key: 'organization-name',
                label: copy.organization,
                value: state.organization || copy.default_organization,
                breakAll: true,
            },
            {
                key: 'organization-icon',
                label: copy.organization_icon,
                value: state.organizationIcon || copy.icon_picker.clear,
                icon: state.organizationIcon || undefined,
            },
            ...(state.organizationLogo
                ? [
                      {
                          key: 'organization-logo',
                          label: copy.organization_logo,
                          value: copy.logo_selected,
                          image: state.organizationLogo,
                      },
                  ]
                : []),
            ...(state.organizationQrLogo
                ? [
                      {
                          key: 'organization-qr-logo',
                          label: copy.organization_qr_logo,
                          value: copy.logo_selected,
                          image: state.organizationQrLogo,
                      },
                  ]
                : []),
            {
                key: 'organization-language',
                label: copy.language,
                value:
                    locales.find(({ code }) => code === state.locale)?.label ??
                    state.locale,
            },
        ],
    },
    catalog: presetStep('catalog', 'globe', true),
    storage_catalog: presetStep('storage_catalog', 'archive'),
    item_catalog: presetStep('item_catalog', 'package'),
    review: {
        component: ReviewStep,
        icon: 'clipboard-check',
    },
};
