import { computed, reactive, ref } from 'vue';
import { home } from '@/routes';
import { provideOnboardingContext } from './context';
import type { OnboardingState } from './context';
import {
    buildPayload,
    buildReviewSections,
    localizedStages,
    resolveFlow,
    REVIEW_STEP,
} from './flow';
import { InstallationRequestError, postInstallation } from './installationApi';
import type { InstallationPreview } from './installationApi';
import type { OnboardingProps } from './types';

export function useOnboarding(
    props: OnboardingProps,
    onNavigate: () => Promise<void>,
) {
    const state = reactive<OnboardingState>({
        locale: props.initialLocale,
        account: {
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
        },
        organization: '',
        organizationIcon: 'building-2',
        organizationLogo: '',
        organizationQrLogo: '',
        logoPending: false,
        qrLogoPending: false,
        selectedCountries: [],
        selectedCurrencies: [],
        catalogSelections: {},
        mode: 'manual',
    });
    const copy = computed(() => props.copy[state.locale]);
    const catalog = computed(() => props.catalog[state.locale]);
    const current = ref(0);
    const busy = ref(false);
    const imagePending = computed(
        () => state.logoPending || state.qrLogoPending,
    );
    const error = ref<string | null>(null);
    const preview = ref<InstallationPreview | null>(null);

    const flow = computed(() => resolveFlow(props));
    const flowValid = computed(() => flow.value !== null);
    const stages = computed(() => localizedStages(flow.value, copy.value));
    const activeStep = computed(() => stages.value[current.value]);
    const complete = computed(
        () => flowValid.value && current.value === stages.value.length,
    );
    const stepHeading = computed(() => {
        if (!complete.value) return activeStep.value;
        return props.setup
            ? {
                  title: copy.value.installed_title,
                  description: copy.value.installed_description,
              }
            : {
                  title: copy.value.completed_title,
                  description: copy.value.completed_description,
              };
    });
    const reviewSections = computed(() =>
        buildReviewSections(
            flow.value,
            state,
            copy.value,
            preview.value,
            props.localization.available,
            catalog.value,
        ),
    );
    const submitLabel = computed(() =>
        activeStep.value?.key === REVIEW_STEP
            ? props.setup
                ? copy.value.finish_setup
                : copy.value.finish
            : copy.value.continue,
    );
    const errorMessage = computed(() => {
        if (!flowValid.value) return copy.value.configuration_error;
        if (error.value === 'validation_failed')
            return copy.value.validation_error;
        if (error.value === 'stale' || error.value === 'unavailable')
            return copy.value.stale_error;
        return error.value ? copy.value.request_error : null;
    });
    const canReload = computed(
        () => error.value === 'stale' || error.value === 'unavailable',
    );

    provideOnboardingContext({
        state,
        copy,
        catalog,
        currentStepKey: computed(() => activeStep.value?.key),
        setup: computed(() => props.setup),
        busy,
        reviewSections,
    });

    async function move(step: number) {
        error.value = null;
        current.value = Math.max(0, Math.min(stages.value.length, step));
        await onNavigate();
    }

    async function advance() {
        const step = activeStep.value;
        const configuration = flow.value;
        if (!configuration || !step || busy.value || imagePending.value) return;
        if (!props.setup) {
            await move(current.value + 1);
            return;
        }

        busy.value = true;
        error.value = null;
        try {
            const steps = buildPayload(configuration, state, catalog.value);
            if (step.key !== REVIEW_STEP) {
                const validateUrl = props.setup.validateUrls[step.key];
                if (!validateUrl) throw new InstallationRequestError('stale');
                await postInstallation(validateUrl, { data: steps[step.key] });
                if (stages.value[current.value + 1]?.key === REVIEW_STEP) {
                    preview.value = await postInstallation<InstallationPreview>(
                        props.setup.previewUrl,
                        { revision: props.setup.revision, steps },
                    );
                }
            } else {
                if (!preview.value) throw new InstallationRequestError('stale');
                await postInstallation(props.setup.completeUrl, {
                    revision: props.setup.revision,
                    proof: preview.value.proof,
                    steps,
                });
                state.account.password = '';
                state.account.password_confirmation = '';
                window.location.assign(home.url());
                return;
            }
            await move(current.value + 1);
        } catch (exception) {
            error.value =
                exception instanceof InstallationRequestError
                    ? exception.code
                    : 'failed';
            await onNavigate();
        } finally {
            busy.value = false;
        }
    }

    return {
        state,
        copy,
        current,
        busy,
        imagePending,
        flowValid,
        stages,
        activeStep,
        complete,
        stepHeading,
        submitLabel,
        errorMessage,
        canReload,
        move,
        advance,
    };
}
