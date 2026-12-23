<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

defineProps<{
    id: string;
    label: string;
    error?: string;
    class?: HTMLAttributes['class'];
    labelClass?: HTMLAttributes['class'];
    errorClass?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div :class="cn('grid gap-2', $props.class)">
        <div
            v-if="$slots['label-action']"
            class="flex items-center justify-between"
        >
            <Label :for="id" :class="labelClass">{{ label }}</Label>
            <slot name="label-action" />
        </div>
        <Label v-else :for="id" :class="labelClass">{{ label }}</Label>
        <slot />
        <slot name="description" />
        <InputError
            v-if="error"
            :id="`${id}-error`"
            :class="errorClass"
            :message="error"
        />
    </div>
</template>
