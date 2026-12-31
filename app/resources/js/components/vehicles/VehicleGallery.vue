<script setup lang="ts">
import { ref } from 'vue';
import ImageViewerDialog from '@/components/media/ImageViewerDialog.vue';
import { __ } from '@/composables/useTranslation';
defineProps<{ images: { key: string; url: string }[]; title: string }>();
const viewing = ref<string | null>(null);
</script>
<template>
    <section
        class="@container rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <h2 class="mb-3 font-semibold">{{ __('item.gallery') }}</h2>
        <div
            class="grid grid-cols-2 gap-3 @min-[30rem]:grid-cols-3 @min-[42rem]:grid-cols-4 @min-[56rem]:grid-cols-5"
        >
            <button
                v-for="(image, index) in images"
                :key="image.key"
                type="button"
                class="aspect-square overflow-hidden rounded-lg border bg-muted/30 focus-visible:ring-2 focus-visible:ring-ring"
                :aria-label="__('item.view_photo') + ' ' + (index + 1)"
                @click="viewing = image.key"
            >
                <img
                    :src="image.url"
                    alt=""
                    loading="lazy"
                    class="size-full object-contain"
                />
            </button>
        </div>
        <ImageViewerDialog v-model="viewing" :images="images" :title="title" />
    </section>
</template>
