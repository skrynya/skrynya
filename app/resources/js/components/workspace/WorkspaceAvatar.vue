<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';

const props = defineProps<{
    image?: string | null;
    icon?: string | null;
    fallback: string;
    large?: boolean;
    size?: 'small' | 'default' | 'card' | 'large' | 'hero';
    cover?: boolean;
}>();
const avatarSize = computed(
    () => props.size ?? (props.large ? 'large' : 'default'),
);
const sizes = {
    small: { avatar: 'size-6 rounded-md', icon: 'size-3.5' },
    default: { avatar: 'size-9 rounded-lg', icon: 'size-5' },
    card: { avatar: 'size-12 rounded-xl', icon: 'size-6' },
    large: { avatar: 'size-16 rounded-lg', icon: 'size-8' },
    hero: {
        avatar: 'size-24 rounded-xl sm:size-28',
        icon: 'size-12 sm:size-14',
    },
};
const failed = ref(false);
watch(
    () => props.image,
    () => {
        failed.value = false;
    },
);
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden bg-brand-tint/10 text-brand dark:bg-brand-tint/15"
        :class="sizes[avatarSize].avatar"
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
        <DynamicIcon
            v-else
            :name="icon"
            :fallback="fallback"
            :class="sizes[avatarSize].icon"
        />
    </span>
</template>
