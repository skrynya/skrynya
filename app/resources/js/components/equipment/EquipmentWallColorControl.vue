<script setup lang="ts">
import { Button } from '@/components/ui/button';
import CompactColorPicker from '@/components/forms/CompactColorPicker.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';

defineProps<{ canSave: boolean; processing: boolean; error?: string }>();
const color = defineModel<string | null>({ required: true });
const emit = defineEmits<{ save: [] }>();
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium">{{
                __('equipment.wall_color')
            }}</span>
            <CompactColorPicker
                v-model="color"
                id="cabinet-wall-color"
                :label="__('equipment.wall_color')"
                :disabled="processing"
                :error="error"
            />
            <span
                v-if="color"
                class="font-mono text-xs text-muted-foreground"
                >{{ color }}</span
            >
            <Button
                type="button"
                size="sm"
                variant="outline"
                :disabled="processing || color === null"
                @click="color = null"
            >
                <DynamicIcon name="rotate-ccw" />{{
                    __('equipment.wall_color_default')
                }}
            </Button>
            <Button
                type="button"
                size="sm"
                :disabled="!canSave || processing"
                @click="emit('save')"
            >
                <DynamicIcon name="check" />{{
                    __('equipment.wall_color_save')
                }}
            </Button>
        </div>
        <InputError v-if="error" :message="error" />
    </div>
</template>
