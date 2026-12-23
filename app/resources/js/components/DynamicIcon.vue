<script setup lang="ts">
import { computed, useAttrs } from 'vue';
import type { Component } from 'vue';
import { useDynamicIcon } from '@/composables/useDynamicIcon';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    name?: string | Component | null;
    fallback?: string | Component;
    size?: number | string;
}>();

const attrs = useAttrs();
const { getIcon } = useDynamicIcon();
const resolvedIcon = computed(() => {
    const fallback =
        typeof props.fallback === 'string'
            ? getIcon(props.fallback)
            : props.fallback;
    if (!props.name) return fallback;
    return typeof props.name === 'string'
        ? getIcon(props.name, fallback)
        : props.name;
});
function forwardedAttrs() {
    return {
        'aria-hidden':
            attrs['aria-label'] || attrs['aria-labelledby'] ? undefined : true,
        ...attrs,
        ...(props.size !== undefined
            ? {
                  size: props.size,
                  width: attrs.width ?? props.size,
                  height: attrs.height ?? props.size,
              }
            : {}),
    };
}
</script>

<template>
    <component
        v-if="resolvedIcon"
        :is="resolvedIcon"
        v-bind="forwardedAttrs()"
    />
</template>
