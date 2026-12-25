<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import AuthWorkspace from '@/layouts/auth/AuthWorkspace.vue';
import { Button } from '@/components/ui/button';
import LanguagePicker from '@/components/LanguagePicker.vue';
import { login } from '@/routes';
import SetupProgress from './SetupProgress.vue';
import type { OnboardingProps } from './types';
import { useOnboarding } from './useOnboarding';

const props = defineProps<OnboardingProps>();
const heading = ref<InstanceType<typeof Heading>>();

async function focusHeading() {
    await nextTick();
    heading.value?.focus({ preventScroll: true });
    window.scrollTo({ top: 0 });
}

const {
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
} = useOnboarding(props, focusHeading);

function reloadSetup() {
    window.location.reload();
}
</script>

<template>
    <Head :title="copy.title" />
    <AuthWorkspace wide setup>
        <template #header>
            <LanguagePicker
                v-model="state.locale"
                :label="copy.language"
                compact
                :disabled="busy || imagePending"
            />
        </template>
        <div
            v-if="!setup"
            class="mb-5 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200"
            role="status"
        >
            {{ copy.preview_notice }}
        </div>
        <SetupProgress
            v-if="!complete && flowValid"
            :stages="stages"
            :current="current"
            :label="copy.steps_label"
        />
        <Heading
            ref="heading"
            variant="auth"
            :title="stepHeading?.title"
            :description="stepHeading?.description"
            description-class="mt-2"
            focusable
        />

        <div
            v-if="errorMessage"
            role="alert"
            class="mb-4 rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
        >
            {{ errorMessage }}
            <Button
                v-if="canReload"
                type="button"
                variant="link"
                @click="reloadSetup"
                >{{ copy.reload }}</Button
            >
        </div>
        <form
            v-if="!complete && activeStep"
            class="space-y-5"
            @submit.prevent="advance"
        >
            <component :is="activeStep.component" :key="activeStep.key" />
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <Button
                    v-if="current > 0"
                    :disabled="busy || imagePending"
                    type="button"
                    variant="outline"
                    size="lg"
                    @click="move(current - 1)"
                    >{{ copy.back }}</Button
                >
                <Button
                    type="submit"
                    :disabled="busy || imagePending"
                    size="lg"
                    class="ml-auto h-11 bg-[#172a4d] text-white hover:bg-[#172a4d]/90 dark:bg-[#ffd347] dark:text-[#172a4d] dark:hover:bg-[#ffd347]/90"
                >
                    {{ submitLabel }}
                </Button>
            </div>
        </form>
        <div v-else-if="complete" class="flex flex-wrap gap-3">
            <Button
                v-if="!setup"
                type="button"
                variant="outline"
                @click="move(0)"
                >{{ copy.restart }}</Button
            >
            <Button as-child
                ><Link :href="login()">{{ copy.login }}</Link></Button
            >
        </div>
    </AuthWorkspace>
</template>
