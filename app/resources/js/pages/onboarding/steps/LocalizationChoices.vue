<script setup lang="ts">
import { Button } from '@/components/ui/button';
import PresetChoiceGroup from '../PresetChoiceGroup.vue';
import { useOnboardingContext } from '../context';

const { state, copy, catalog, setup } = useOnboardingContext();
</script>

<template>
    <fieldset class="space-y-2">
        <legend class="mb-2 text-sm font-semibold">
            {{ copy.mode }}
        </legend>
        <label
            class="flex cursor-pointer items-center gap-3 rounded-md border border-border p-3 text-sm has-checked:border-blue-600 has-checked:bg-blue-50 dark:has-checked:bg-blue-950/50"
        >
            <input
                v-model="state.mode"
                type="radio"
                value="manual"
                class="accent-blue-700"
            />
            {{ copy.manual }}
        </label>
        <label
            class="flex cursor-pointer items-center gap-3 rounded-md border border-border p-3 text-sm has-checked:border-blue-600 has-checked:bg-blue-50 dark:has-checked:bg-blue-950/50"
        >
            <input
                v-model="state.mode"
                type="radio"
                value="restore"
                :disabled="!!setup"
                class="accent-blue-700"
            />
            {{ copy.restore }}
        </label>
    </fieldset>
    <template v-if="state.mode === 'manual'">
        <PresetChoiceGroup
            v-model="state.selectedCountries"
            :title="copy.countries"
            :copy="copy.choices"
            icon="globe"
            flags
            :options="catalog.countries"
        />
        <PresetChoiceGroup
            v-model="state.selectedCurrencies"
            :title="copy.currencies"
            :copy="copy.choices"
            icon="coins"
            :options="catalog.currencies"
        />
    </template>
    <div
        v-else
        class="rounded-lg border border-dashed border-border px-4 py-8 text-center"
    >
        <p class="text-sm font-medium">{{ copy.backup }}</p>
        <p class="mt-2 text-xs text-muted-foreground">
            {{ copy.backup_notice }}
        </p>
        <Button type="button" variant="outline" class="mt-4" disabled>{{
            copy.choose_file
        }}</Button>
    </div>
</template>
