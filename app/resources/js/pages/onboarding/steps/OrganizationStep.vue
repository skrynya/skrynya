<script setup lang="ts">
import IconPicker from '@/components/IconPicker.vue';
import LogoPicker from '@/components/LogoPicker.vue';
import InputField from '@/components/forms/InputField.vue';
import FormField from '@/components/forms/FormField.vue';
import LanguagePicker from '@/components/LanguagePicker.vue';
import { useOnboardingContext } from '../context';

const { state, copy, setup, busy } = useOnboardingContext();
</script>

<template>
    <InputField
        :label="copy.organization_name"
        id="organization"
        v-model="state.organization"
        :required="!!setup"
        class="h-11"
        :placeholder="copy.default_organization"
        autocomplete="off"
    />
    <FormField id="organization-icon" :label="copy.organization_icon">
        <IconPicker
            v-model="state.organizationIcon"
            trigger-id="organization-icon"
            fallback="building-2"
            :labels="copy.icon_picker"
            :disabled="busy"
            allow-clear
        />
    </FormField>
    <FormField id="organization-logo" :label="copy.organization_logo">
        <LogoPicker
            v-model="state.organizationLogo"
            id="organization-logo"
            :choose="copy.logo_choose"
            :crop-copy="copy.image_crop"
            :remove="copy.logo_remove"
            :invalid="copy.logo_invalid"
            :hint="copy.logo_hint"
            :preview-label="copy.organization_logo"
            :disabled="busy || state.qrLogoPending"
            @processing="state.logoPending = $event"
        />
    </FormField>
    <FormField id="organization-qr-logo" :label="copy.organization_qr_logo">
        <LogoPicker
            v-model="state.organizationQrLogo"
            id="organization-qr-logo"
            :choose="copy.logo_choose"
            :remove="copy.logo_remove"
            :invalid="copy.logo_invalid"
            :hint="copy.qr_logo_hint"
            :preview-label="copy.organization_qr_logo"
            :crop="false"
            :disabled="busy || state.logoPending"
            @processing="state.qrLogoPending = $event"
        />
    </FormField>
    <FormField id="setup-language" :label="copy.language">
        <LanguagePicker
            id="setup-language"
            v-model="state.locale"
            :label="copy.language"
            :disabled="busy"
        />
    </FormField>
</template>
