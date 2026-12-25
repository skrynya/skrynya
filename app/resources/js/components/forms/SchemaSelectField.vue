<script setup lang="ts">
import { computed } from 'vue';
import FormField from './FormField.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { SchemaField, SchemaValue } from '@/types/form-schema';

const props = defineProps<{
    id: string;
    field: SchemaField;
    error?: string;
    disabled?: boolean;
}>();
const value = defineModel<SchemaValue>({ required: true });
type OptionAvatar = {
    value: string | number;
    icon?: string | null;
    image?: string | null;
};
const configuration = computed(() =>
    Array.isArray(props.field.props) ? {} : props.field.props,
);
const fallback = computed(() =>
    typeof configuration.value.optionAvatarFallback === 'string'
        ? configuration.value.optionAvatarFallback
        : null,
);
const avatars = computed(() => {
    const entries = configuration.value.optionAvatars;
    if (!Array.isArray(entries)) return new Map<string, OptionAvatar>();
    return new Map(
        entries
            .filter(
                (entry): entry is OptionAvatar =>
                    entry &&
                    typeof entry === 'object' &&
                    ['string', 'number'].includes(typeof entry.value) &&
                    (entry.icon == null || typeof entry.icon === 'string') &&
                    (entry.image == null || typeof entry.image === 'string'),
            )
            .map((entry) => [String(entry.value), entry]),
    );
});
const selected = computed(() =>
    props.field.options.find(
        (option) => String(option.value) === String(value.value ?? ''),
    ),
);
function avatar(option: string | number) {
    return avatars.value.get(String(option));
}
</script>

<template>
    <FormField :id="id" :label="field.label" :error="error">
        <Select
            :model-value="String(value ?? '')"
            :disabled="disabled"
            @update:model-value="value = String($event)"
        >
            <SelectTrigger
                :id="id"
                class="w-full"
                :class="fallback ? 'data-[size=default]:h-12' : ''"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
            >
                <SelectValue v-if="fallback && selected">
                    <span class="flex min-w-0 items-center gap-2">
                        <WorkspaceAvatar
                            :image="avatar(selected.value)?.image"
                            :icon="avatar(selected.value)?.icon"
                            :fallback="fallback"
                            cover
                        />
                        <span class="truncate">{{ selected.label }}</span>
                    </span>
                </SelectValue>
                <SelectValue
                    v-else
                    :placeholder="field.placeholder ?? undefined"
                />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in field.options"
                    :key="option.value"
                    :value="String(option.value)"
                    :disabled="option.disabled"
                >
                    <WorkspaceAvatar
                        v-if="fallback"
                        :image="avatar(option.value)?.image"
                        :icon="avatar(option.value)?.icon"
                        :fallback="fallback"
                        cover
                    />
                    <span class="truncate">{{ option.label }}</span>
                </SelectItem>
            </SelectContent>
        </Select>
    </FormField>
</template>
