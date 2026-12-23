<script setup lang="ts">
import { computed } from 'vue';
import LocalizationChoices from './LocalizationChoices.vue';
import PresetChoiceGroup from '../PresetChoiceGroup.vue';
import { useOnboardingContext } from '../context';

const { state, copy, catalog, currentStepKey } = useOnboardingContext();

const groups = computed(() =>
    catalog.value.groups.filter((group) => group.step === currentStepKey.value),
);
const hasDependencies = computed(() =>
    groups.value.some((group) =>
        group.options.some((option) => option.dependency),
    ),
);

const requiredValues = computed(() => {
    const groups: Record<string, string[]> = {};
    for (const group of catalog.value.groups) {
        for (const option of group.options) {
            const dependency = option.dependency;
            if (
                dependency &&
                state.catalogSelections[group.key]?.includes(option.value)
            ) {
                (groups[dependency.group] ??= []).push(dependency.value);
            }
        }
    }
    return groups;
});

function select(group: string, values: string[]) {
    state.catalogSelections[group] = values;
    // Each selected child requires its parent, irrespective of the order of groups.
    let changed: boolean;
    do {
        changed = false;
        for (const current of catalog.value.groups) {
            const selected = state.catalogSelections[current.key] ?? [];
            for (const option of current.options) {
                const dependency = option.dependency;
                if (!dependency || !selected.includes(option.value)) continue;
                const parents = state.catalogSelections[dependency.group] ?? [];
                if (!parents.includes(dependency.value)) {
                    state.catalogSelections[dependency.group] = [
                        ...parents,
                        dependency.value,
                    ];
                    changed = true;
                }
            }
        }
    } while (changed);
}
</script>

<template>
    <LocalizationChoices v-if="currentStepKey === 'catalog'" />
    <template v-if="state.mode === 'manual'">
        <p v-if="hasDependencies" class="text-xs text-muted-foreground">
            {{ copy.catalog_dependency_hint }}
        </p>
        <PresetChoiceGroup
            v-for="group in groups"
            :key="group.key"
            :model-value="state.catalogSelections[group.key] ?? []"
            :title="group.label"
            :copy="copy.choices"
            :icon="group.icon ?? 'boxes'"
            :options="group.options"
            :locked-values="requiredValues[group.key]"
            @update:model-value="select(group.key, $event)"
        />
    </template>
    <p
        v-else-if="currentStepKey !== 'catalog'"
        class="text-sm text-muted-foreground"
    >
        {{ copy.backup_notice }}
    </p>
</template>
