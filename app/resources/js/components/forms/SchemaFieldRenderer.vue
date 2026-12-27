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
import SchemaSelectField from './SchemaSelectField.vue';
import DimensionField from './DimensionField.vue';
import SchemaMultiSelectField from './SchemaMultiSelectField.vue';
import ChoiceOptionsField from './ChoiceOptionsField.vue';
import AttributeDefaultField from './AttributeDefaultField.vue';
import ThemeEditor from './ThemeEditor.vue';
import { themeValue, type ThemeValue } from '@/types/theme';
import type {
    SchemaField,
    SchemaValues,
    ChoiceOption,
    SchemaValue,
    LogoPickerLabels,
} from '@/types/form-schema';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    id: string;
    field: SchemaField;
    error?: string;
    dimensionErrors?: Record<string, string>;
    nestedErrors?: Record<string, string>;
    formValues?: SchemaValues;
    disabled?: boolean;
    iconCopy?: IconPickerCopy | null;
    logoCopy?: LogoPickerLabels | null;
    accentFallback?: string | null;
    themeFallback?: ThemeValue;
    mediaPreview?: string | null;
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
        <DimensionField
            v-else-if="field.component === 'dimension'"
            :id="id"
            :label="field.label"
            :model-value="
                value !== null &&
                typeof value === 'object' &&
                !Array.isArray(value) &&
                'unit' in value
                    ? value
                    : null
            "
            :options="field.options"
            :default-unit="
                typeof configuration.defaultUnit === 'string'
                    ? configuration.defaultUnit
                    : undefined
            "
            :min="
                typeof configuration.min === 'number'
                    ? configuration.min
                    : undefined
            "
            :max="
                typeof configuration.max === 'number'
                    ? configuration.max
                    : undefined
            "
            :precision="
                typeof configuration.precision === 'number'
                    ? configuration.precision
                    : undefined
            "
            :error="error"
            :errors="dimensionErrors"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <SchemaMultiSelectField
            v-else-if="field.component === 'multi-select'"
            :id="id"
            :field="field"
            :model-value="
                Array.isArray(value)
                    ? value.filter(
                          (item): item is string | number =>
                              typeof item === 'string' ||
                              typeof item === 'number',
                      )
                    : []
            "
            :error="error ?? Object.values(nestedErrors ?? {})[0]"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <ChoiceOptionsField
            v-else-if="field.component === 'attribute-options'"
            :id="id"
            :label="field.label"
            :model-value="
                Array.isArray(value)
                    ? value.filter(
                          (item): item is ChoiceOption =>
                              typeof item === 'object',
                      )
                    : []
            "
            :error="error"
            :errors="nestedErrors"
            :icon-copy="iconCopy"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <AttributeDefaultField
            v-else-if="field.component === 'attribute-default'"
            :id="id"
            :field="field"
            :model-value="value"
            :values="formValues ?? {}"
            :error="error"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <SwitchField
            v-else-if="field.component === 'switch'"
            :id="id"
            :label="field.label"
            :error="error"
            :model-value="Boolean(value)"
            :disabled="locked"
            @update:model-value="value = $event"
        />
        <SchemaSelectField
            v-else-if="field.component === 'select'"
            :id="id"
            :field="field"
            :model-value="value"
            :error="error"
            :disabled="locked"
            @update:model-value="value = $event"
        />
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
                class="w-full rounded-md border border-input bg-[var(--field-surface)] px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                @input="value = ($event.target as HTMLTextAreaElement).value"
            />
        </FormField>
        <ThemeEditor
            v-else-if="field.component === 'theme'"
            :id="id"
            :model-value="themeValue(value)"
            :fallback="themeFallback ?? themeValue()"
            :inherit="configuration.inherit === true"
            :errors="nestedErrors"
            :disabled="locked"
            @update:model-value="value = $event"
        />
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
                :current-preview="mediaPreview"
                :max-dimension="
                    typeof configuration.maxDimension === 'number'
                        ? configuration.maxDimension
                        : undefined
                "
                :max-bytes="
                    typeof configuration.maxBytes === 'number'
                        ? configuration.maxBytes
                        : undefined
                "
                :wide="configuration.wide === true"
                :crop="configuration.crop !== false"
                :crop-aspect-ratio="
                    typeof configuration.cropAspectRatio === 'number'
                        ? configuration.cropAspectRatio
                        : undefined
                "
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
            v-else-if="
                field.component === 'input' || field.component === 'number'
            "
            :id="id"
            :label="field.label"
            :error="error"
            :model-value="String(value ?? '')"
            :type="
                field.component === 'number'
                    ? 'number'
                    : configuration.type === 'date'
                      ? 'date'
                      : 'text'
            "
            :min="
                typeof configuration.min === 'number'
                    ? configuration.min
                    : undefined
            "
            :max="
                typeof configuration.max === 'number'
                    ? configuration.max
                    : undefined
            "
            :step="
                typeof configuration.step === 'number'
                    ? configuration.step
                    : undefined
            "
            :maxlength="maximum"
            :required="field.required"
            :disabled="locked"
            :placeholder="field.placeholder ?? undefined"
            :inputmode="
                typeof configuration.inputmode === 'string'
                    ? configuration.inputmode
                    : undefined
            "
            autocomplete="off"
            @update:model-value="
                value =
                    configuration.inputmode === 'decimal'
                        ? String($event).replace(',', '.')
                        : String($event)
            "
        />
        <p v-else role="alert" class="text-sm text-error-text">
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
