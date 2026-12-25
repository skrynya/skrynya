import { describe, expect, it } from 'vite-plus/test';
import { stepRegistry } from '@/pages/onboarding/stepRegistry';
import type { OnboardingState } from '@/pages/onboarding/context';
import type { PreviewCatalog, PreviewCopy } from '@/pages/onboarding/types';

const state: OnboardingState = {
    locale: 'en',
    account: { name: '', email: '', password: '', password_confirmation: '' },
    organization: 'Skrynya',
    organizationIcon: 'building-2',
    organizationLogo: 'data:image/png;base64,brand',
    organizationQrLogo: 'data:image/png;base64,qr',
    logoPending: false,
    qrLogoPending: false,
    selectedCountries: [],
    selectedCurrencies: [],
    catalogSelections: {},
    mode: 'manual',
};
const catalog: PreviewCatalog = { countries: [], currencies: [], groups: [] };
const copy = {
    organization: 'Organization',
    organization_icon: 'Icon',
    organization_logo: 'Organization logo',
    organization_qr_logo: 'QR code logo',
    logo_selected: 'Logo selected',
    language: 'Language',
} as PreviewCopy;

describe('onboarding organization branding', () => {
    const step = stepRegistry.organization!;

    it('submits and previews both logos independently', () => {
        expect(step.payload!(state, catalog)).toMatchObject({
            logo: state.organizationLogo,
            qr_logo: state.organizationQrLogo,
        });
        expect(step.reviewRows!(state, copy, null, [], catalog)).toEqual(
            expect.arrayContaining([
                expect.objectContaining({
                    key: 'organization-logo',
                    image: state.organizationLogo,
                }),
                expect.objectContaining({
                    key: 'organization-qr-logo',
                    image: state.organizationQrLogo,
                }),
            ]),
        );
    });

    it('omits the QR preview and submits null when removed', () => {
        const withoutQr = { ...state, organizationQrLogo: '' };
        expect(step.payload!(withoutQr, catalog)).toMatchObject({
            logo: state.organizationLogo,
            qr_logo: null,
        });
        expect(
            step.reviewRows!(withoutQr, copy, null, [], catalog).map(
                (row) => row.key,
            ),
        ).not.toContain('organization-qr-logo');
    });
});
