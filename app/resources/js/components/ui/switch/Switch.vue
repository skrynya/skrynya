<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

defineProps<{
    id?: string;
    disabled?: boolean;
    class?: HTMLAttributes['class'];
}>();
const checked = defineModel<boolean>({ required: true });
</script>

<template>
    <SwitchRoot
        v-model="checked"
        :id="id"
        :disabled="disabled"
        type="button"
        :class="cn(
            'inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent bg-muted-foreground/35 outline-none transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary',
            $props.class,
        )"
    >
        <SwitchThumb class="pointer-events-none block size-5 rounded-full bg-background shadow-sm transition-transform data-[state=checked]:translate-x-5 data-[state=checked]:bg-primary-foreground data-[state=unchecked]:translate-x-0 motion-reduce:transition-none" />
    </SwitchRoot>
</template>
