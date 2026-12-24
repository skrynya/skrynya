<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import AccentColorField from '@/components/forms/AccentColorField.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/system-settings/accent';

const page = usePage();
const accent = computed(() => page.props.workspace?.accent);
const form = useForm({
    accent_color: accent.value?.global ?? (null as string | null),
});
watch(
    () => accent.value?.global,
    (value) => {
        form.defaults('accent_color', value ?? null);
        form.reset('accent_color');
    },
);
</script>

<template>
    <section v-if="accent" class="space-y-5">
        <Heading
            variant="small"
            :title="__('appearance.global_accent_title')"
            :description="__('appearance.global_accent_description')"
        />
        <form
            class="space-y-4"
            @submit.prevent="form.patch(update.url(), { preserveScroll: true })"
        >
            <AccentColorField
                id="global-accent"
                v-model="form.accent_color"
                :disabled="form.processing || !accent.canEditGlobal"
                :error="form.errors.accent_color"
            />
            <Button
                v-if="accent.canEditGlobal"
                type="submit"
                :disabled="form.processing || !form.isDirty"
                >{{ __('appearance.accent_save') }}</Button
            >
        </form>
    </section>
</template>
