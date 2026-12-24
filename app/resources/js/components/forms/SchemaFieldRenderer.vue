<script setup lang="ts">
import { computed } from 'vue';
import FormField from '@/components/forms/FormField.vue';
import InputField from '@/components/forms/InputField.vue';
import IconPicker from '@/components/IconPicker.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import SwitchField from '@/components/forms/SwitchField.vue';
import ColorField from '@/components/forms/ColorField.vue';
import AccentColorField from '@/components/forms/AccentColorField.vue';
import LogoPicker from '@/components/LogoPicker.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    SchemaField,
    SchemaValue,
    LogoPickerLabels,
} from '@/types/form-schema';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    id: string;
    field: SchemaField;
    error?: string;
    disabled?: boolean;
    iconCopy?: IconPickerCopy | null;
    logoCopy?: LogoPickerLabels | null;
    accentFallback?: string | null;
}>();
const value = defineModel<SchemaValue>({ required: true });
defineEmits<{ processing: [pending: boolean] }>();
const locked = computed(
    () => props.disabled || props.field.disabled || props.field.readOnly,
);
const configuration = computed<Record<string, unknown>>(() =>
    Array.isArray(props.field.props) ? {} : props.field.props,
);
const maximum = computed(() =>
    typeof configuration.value.maxlength === 'number'
        ? configuration.value.maxlength
        : undefined,
);
const fallback = computed(() =>
    typeof configuration.value.fallback === 'string'
        ? configuration.value.fallback
        : undefined,
);
</script>

<template>
    <div>
        <FormField
            v-if="field.component === 'icon-picker' && iconCopy"
            :id="id"
            :label="field.label"
            :error="error"
        >
            <IconPicker
                :model-value="String(value ?? '')"
                :trigger-id="id"
                :labels="iconCopy"
                :fallback="fallback"
                :allow-clear="!field.required"
                :disabled="locked"
                @update:model-value="value = $event"
            />
        </FormField>
        <SwitchField
            v-else-if="field.component === 'switch'"
            :id="id"
            :label="field.label"
            :error="error"
            :model-value="Boolean(value)"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <FormField
            v-else-if="field.component === 'select'"
            :id="id"
            :label="field.label"
            :error="error"
        >
            <Select
                :model-value="String(value ?? '')"
                :disabled="locked"
                @update:model-value="value = String($event)"
            >
                <SelectTrigger
                    :id="id"
                    class="w-full"
                    :aria-invalid="!!error"
                    :aria-describedby="error ? id + '-error' : undefined"
                >
                    <SelectValue
                        :placeholder="field.placeholder ?? undefined"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in field.options"
                        :key="option.value"
                        :value="String(option.value)"
                        :disabled="option.disabled"
                        >{{ option.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </FormField>
        <FormField
            v-else-if="field.component === 'textarea'"
            :id="id"
            :label="field.label"
            :error="error"
        >
            <textarea
                :id="id"
                :value="String(value ?? '')"
                :maxlength="maximum"
                :rows="
                    typeof configuration.rows === 'number'
                        ? configuration.rows
                        : 3
                "
                :required="field.required"
                :disabled="locked"
                :placeholder="field.placeholder ?? undefined"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                @input="value = ($event.target as HTMLTextAreaElement).value"
            />
        </FormField>
        <AccentColorField
            v-else-if="field.component === 'accent-color'"
            :id="id"
            :label="field.label"
            :model-value="typeof value === 'string' && value ? value : null"
            :fallback="accentFallback"
            :inherit="configuration.inherit === true"
            :error="error"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <FormField
            v-else-if="field.component === 'logo-picker' && logoCopy"
            :id="id"
            :label="field.label"
            :error="error"
        >
            <LogoPicker
                :id="id"
                :model-value="String(value ?? '')"
                :choose="logoCopy.choose"
                :remove="logoCopy.remove"
                :invalid="logoCopy.invalid"
                :hint="field.description ?? ''"
                :preview-label="field.label"
                :disabled="locked"
                @update:model-value="value = $event"
                @processing="$emit('processing', $event)"
            />
        </FormField>
        <ColorField
            v-else-if="field.component === 'color'"
            :id="id"
            :label="field.label"
            :error="error"
            :model-value="String(value ?? '')"
            :required="field.required"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <InputField
            v-else-if="field.component === 'input'"
            :id="id"
            :label="field.label"
            :error="error"
            :model-value="String(value ?? '')"
            :maxlength="maximum"
            :required="field.required"
            :disabled="locked"
            :placeholder="field.placeholder ?? undefined"
            autocomplete="off"
            @update:model-value="value = String($event)"
        />
        <p v-else role="alert" class="text-sm text-destructive">
            {{ __('system_settings.unsupported_component') }}: {{ field.label }}
        </p>
        <p
            v-if="field.description && field.component !== 'logo-picker'"
            class="mt-1 text-sm text-muted-foreground"
        >
            {{ field.description }}
        </p>
    </div>
</template>
