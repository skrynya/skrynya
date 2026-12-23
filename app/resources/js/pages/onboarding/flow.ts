import type { OnboardingState, ReviewSection } from './context';
import type { InstallationPreview } from './installationApi';
import { stepRegistry } from './stepRegistry';
import type { StepDefinition } from './stepRegistry';
import type { LocaleOption } from '@/types/localization';
import type { OnboardingProps, PreviewCopy, PreviewCatalog } from './types';

export const REVIEW_STEP = 'review';

type DataStep = StepDefinition & {
    key: string;
    payload: NonNullable<StepDefinition['payload']>;
};

type Step = StepDefinition & { key: string };
type Flow = { dataSteps: DataStep[]; steps: Step[] };

export function resolveFlow(props: OnboardingProps): Flow | null {
    const keys = props.steps;
    if (
        !keys.length ||
        new Set(keys).size !== keys.length ||
        keys.includes(REVIEW_STEP) ||
        (props.setup &&
            Object.keys(props.setup.validateUrls).length !== keys.length)
    )
        return null;

    const dataSteps: DataStep[] = [];
    for (const key of keys) {
        if (
            !Object.hasOwn(stepRegistry, key) ||
            (props.setup && !Object.hasOwn(props.setup.validateUrls, key))
        )
            return null;

        const definition = stepRegistry[key];
        if (!definition?.payload) return null;
        dataSteps.push({ ...definition, key, payload: definition.payload });
    }

    const review = stepRegistry[REVIEW_STEP];
    if (!review || review.payload) return null;
    const steps = [...dataSteps, { ...review, key: REVIEW_STEP }];
    if (
        !steps.every(({ key }) =>
            Object.values(props.copy).every(
                ({ stages }) =>
                    Object.hasOwn(stages, key) &&
                    !!stages[key]?.title &&
                    !!stages[key]?.label,
            ),
        )
    )
        return null;

    return { dataSteps, steps };
}

export function localizedStages(flow: Flow | null, copy: PreviewCopy) {
    return (
        flow?.steps.map((step) => ({ ...step, ...copy.stages[step.key]! })) ??
        []
    );
}

export function buildPayload(
    flow: Flow,
    state: OnboardingState,
    catalog: PreviewCatalog,
): Record<string, object> {
    return Object.fromEntries(
        flow.dataSteps.map((step) => [step.key, step.payload(state, catalog)]),
    );
}

export function buildReviewSections(
    flow: Flow | null,
    state: OnboardingState,
    copy: PreviewCopy,
    preview: InstallationPreview | null,
    locales: readonly LocaleOption[],
    catalog: PreviewCatalog,
): ReviewSection[] {
    return (
        flow?.dataSteps.flatMap((step) => {
            const rows = (
                step.reviewRows?.(state, copy, preview, locales, catalog) ?? []
            ).filter((row) => row.value !== 0);
            const stage = copy.stages[step.key];
            if (!rows.length || !stage) return [];
            return [
                {
                    key: step.key,
                    label: stage.review_label ?? stage.label,
                    icon: step.icon,
                    rows,
                },
            ];
        }) ?? []
    );
}
