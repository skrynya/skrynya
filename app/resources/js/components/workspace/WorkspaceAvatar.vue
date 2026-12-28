<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import CountryFlag from '@/components/CountryFlag.vue';
import type { AvatarColorMode } from '@/types/ui';
import {
    filledColorStyle,
    validAccentColor,
} from '@/composables/useWorkspaceAccent';

const props = defineProps<{
    image?: string | null;
    icon?: string | null;
    flag?: string | null;
    color?: string | null;
    foregroundColor?: string | null;
    colorMode?: AvatarColorMode;
    fallback: string;
    large?: boolean;
    size?: 'small' | 'filter' | 'default' | 'card' | 'large' | 'hero';
    cover?: boolean;
}>();
const avatarSize = computed(
    () => props.size ?? (props.large ? 'large' : 'default'),
);
const sizes = {
    small: { avatar: 'size-6 rounded-md', icon: 'size-3.5' },
    filter: { avatar: 'size-7 rounded-md', icon: 'size-4' },
    default: { avatar: 'size-9 rounded-lg', icon: 'size-5' },
    card: { avatar: 'size-12 rounded-xl', icon: 'size-6' },
    large: { avatar: 'size-16 rounded-lg', icon: 'size-8' },
    hero: {
        avatar: 'size-24 rounded-xl sm:size-28',
        icon: 'size-12 sm:size-14',
    },
};
const failed = ref(false);
const iconOnly = computed(() => !props.image || failed.value);
const transparentIcon = computed(
    () => iconOnly.value && props.colorMode === 'icon',
);
const iconColor = computed(() => {
    if (!iconOnly.value || props.flag) return undefined;
    if (transparentIcon.value) {
        return {
            color: validAccentColor(props.foregroundColor)
                ? props.foregroundColor
                : validAccentColor(props.color)
                  ? props.color
                  : undefined,
        };
    }
    return filledColorStyle(props.color, props.foregroundColor);
});
watch(
    () => props.image,
    () => {
        failed.value = false;
    },
);
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden text-brand"
        :class="[
            sizes[avatarSize].avatar,
            transparentIcon
                ? 'bg-transparent'
                : 'bg-brand-tint/10 dark:bg-brand-tint/15',
        ]"
        :style="iconColor"
    >
        <img
            v-if="image && !failed"
            :key="image"
            :src="image"
            alt=""
            class="size-full"
            :class="cover ? 'object-cover' : 'object-contain'"
            @error="failed = true"
        />
        <CountryFlag v-else-if="flag" :code="flag" />
        <DynamicIcon
            v-else
            :name="icon"
            :fallback="fallback"
            :class="sizes[avatarSize].icon"
        />
    </span>
</template>
