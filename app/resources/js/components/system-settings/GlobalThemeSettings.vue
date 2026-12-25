<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import ThemeEditor from '@/components/forms/ThemeEditor.vue';
import { themeValue } from '@/types/theme';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/system-settings/theme';

const page = usePage();
const settings = computed(() => page.props.workspace?.theme);
const form = useForm({
    theme: themeValue(settings.value?.global),
});
watch(
    () => settings.value?.global,
    (value) => {
        form.defaults('theme', themeValue(value));
        form.reset('theme');
    },
);
</script>

<template>
    <section v-if="settings" class="space-y-5">
        <Heading
            variant="small"
            :title="__('appearance.global_theme_title')"
            :description="__('appearance.global_theme_description')"
        />
        <form
            class="space-y-4"
            @submit.prevent="form.patch(update.url(), { preserveScroll: true })"
        >
            <ThemeEditor
                id="global-theme"
                v-model="form.theme"
                :fallback="settings.defaults"
                :disabled="form.processing || !settings.canEditGlobal"
                :errors="
                    Object.fromEntries(
                        Object.entries(form.errors)
                            .filter(([key]) => key.startsWith('theme.'))
                            .map(([key, value]) => [key.slice(6), value]),
                    )
                "
            />
            <Button
                v-if="settings.canEditGlobal"
                type="submit"
                :disabled="form.processing"
                >{{ __('appearance.theme_save') }}</Button
            >
        </form>
    </section>
</template>
