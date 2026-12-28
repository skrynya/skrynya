<script setup lang="ts">
import { useTemplateRef } from 'vue';
import CompactColorPicker from './CompactColorPicker.vue';
import IconPicker from '@/components/IconPicker.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';
import type { ChoiceOption } from '@/types/form-schema';

defineProps<{
    id: string;
    iconCopy?: IconPickerCopy | null;
    editing: boolean;
    duplicate: boolean;
    invalidColor: boolean;
    canApply: boolean;
    disabled?: boolean;
}>();
const draft = defineModel<ChoiceOption>({ required: true });
defineEmits<{ apply: []; cancel: [] }>();
const input = useTemplateRef('input');
function update(patch: Partial<ChoiceOption>) {
    draft.value = { ...draft.value, ...patch };
}
defineExpose({ focus: () => input.value?.$el?.focus() });
</script>

<template>
    <div class="flex min-w-0 flex-wrap items-center gap-2">
        <IconPicker
            v-if="iconCopy && !editing"
            :model-value="draft.icon ?? ''"
            :labels="iconCopy"
            fallback="tag"
            compact
            :show-help="false"
            allow-clear
            :disabled="disabled"
            @update:model-value="update({ icon: $event || null })"
        />
        <CompactColorPicker
            v-if="!editing"
            :id="id + '-draft-color'"
            :model-value="draft.color"
            @update:model-value="update({ color: $event })"
            :label="__('custom_attribute.option_color')"
            :disabled="disabled"
        />
        <CompactColorPicker
            v-if="!editing"
            :id="id + '-draft-foreground'"
            :model-value="draft.foreground_color ?? null"
            @update:model-value="update({ foreground_color: $event })"
            :label="__('custom_attribute.option_foreground_color')"
            :disabled="disabled"
            foreground
        />
        <div class="flex min-w-36 flex-1 items-center gap-2">
            <Input
                :id="id"
                ref="input"
                :model-value="draft.value"
                @update:model-value="update({ value: String($event) })"
                :aria-label="__('custom_attribute.option_value')"
                :placeholder="__('custom_attribute.option_value')"
                :aria-invalid="duplicate"
                :disabled="disabled"
                maxlength="255"
                class="min-w-24 flex-1"
                @keydown.enter.prevent="$emit('apply')"
            />
            <Button
                type="button"
                size="icon"
                :disabled="!canApply"
                :aria-label="
                    __(
                        !editing
                            ? 'custom_attribute.add_option'
                            : 'custom_attribute.save_option',
                    )
                "
                :title="
                    __(
                        !editing
                            ? 'custom_attribute.add_option'
                            : 'custom_attribute.save_option',
                    )
                "
                @click="$emit('apply')"
            >
                <DynamicIcon
                    :name="!editing ? 'plus' : 'check'"
                    class="size-4"
                />
            </Button>
            <Button
                v-if="editing"
                type="button"
                size="icon-sm"
                variant="ghost"
                :aria-label="__('custom_attribute.cancel_option_edit')"
                :disabled="disabled"
                @click="$emit('cancel')"
            >
                <DynamicIcon name="x" class="size-4" />
            </Button>
        </div>
    </div>
    <InputError
        v-if="duplicate"
        :message="__('custom_attribute.duplicate_option')"
    />
    <InputError
        v-if="invalidColor"
        :message="__('custom_attribute.invalid_option_color')"
    />
</template>
