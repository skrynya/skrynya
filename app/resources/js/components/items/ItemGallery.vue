<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import MultiImagePicker from '@/components/media/MultiImagePicker.vue';
import ImageViewerDialog from '@/components/media/ImageViewerDialog.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';
import { addGallery, removeGallery } from '@/routes/items';
import type { ItemDetailProps } from '@/types/items';

const props =
    defineProps<
        Pick<
            ItemDetailProps,
            | 'organization'
            | 'record'
            | 'gallery'
            | 'galleryLimit'
            | 'canEdit'
            | 'logoCopy'
        >
    >();
const form = useForm<{ images: string[] }>({ images: [] });
const maximum = computed(() =>
    Math.max(0, props.galleryLimit - props.gallery.length),
);
const errors = computed(() => [...new Set(Object.values(form.errors))]);
const viewing = ref<string | null>(null);
const open = ref(false);
const pending = ref(false);
const removeOpen = ref(false);
const selected = ref<string | null>(null);
const url = computed(() =>
    addGallery.url({
        organization: props.organization.id,
        item: props.record.id,
    }),
);
function show() {
    form.resetAndClearErrors();
    open.value = true;
}
function submit() {
    form.post(url.value, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
const definition = {
    titleKey: 'item.remove_gallery',
    descriptionKey: 'item.remove_gallery_confirm',
    noticeKeys: [],
    icon: 'trash-2',
    confirmLabelKey: 'item.remove_gallery',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <section
        v-if="gallery.length || canEdit"
        class="@container rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('item.gallery') }}</h2>
            <Button
                v-if="canEdit && maximum > 0"
                size="sm"
                variant="outline"
                type="button"
                @click="show"
                ><DynamicIcon name="plus" />{{ __('item.add_gallery') }}</Button
            >
        </div>
        <div
            v-if="gallery.length"
            class="grid grid-cols-2 gap-3 @min-[30rem]:grid-cols-3 @min-[42rem]:grid-cols-4 @min-[56rem]:grid-cols-5"
        >
            <div
                v-for="image in gallery"
                :key="image.key"
                class="relative overflow-hidden rounded-lg border border-border"
            >
                <button
                    type="button"
                    class="relative block aspect-square w-full focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :aria-label="__('item.view_photo')"
                    @click="viewing = image.key"
                >
                    <img
                        :src="image.url"
                        class="absolute inset-0 size-full bg-muted/30 object-contain"
                        alt=""
                        loading="lazy"
                    />
                </button>
                <Button
                    v-if="canEdit"
                    :aria-label="__('item.remove_gallery')"
                    class="absolute top-1 right-1 bg-card text-destructive"
                    size="icon"
                    variant="outline"
                    type="button"
                    @click="
                        selected = image.key;
                        removeOpen = true;
                    "
                    ><DynamicIcon name="trash-2"
                /></Button>
            </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
            {{ __('floor.no_records') }}
        </p>
        <ImageViewerDialog
            v-model="viewing"
            :images="gallery"
            :title="record.name"
        />
        <FormDialog
            v-model:open="open"
            :title="__('item.add_gallery')"
            :description="record.name"
            icon="image"
            :cancel-label="__('access.cancel')"
            :submit-label="__('access.save')"
            :busy="form.processing || pending"
            :submit-disabled="
                !form.images.length || form.images.length > maximum
            "
            @submit="submit"
        >
            <MultiImagePicker
                id="gallery-images"
                v-model="form.images"
                :choose="__('item.choose_photos')"
                :remove="logoCopy.remove"
                :invalid="logoCopy.invalid"
                :limit-message="__('item.gallery_limit')"
                :max-files="maximum"
                :disabled="form.processing"
                @processing="pending = $event"
            />
            <p class="text-xs text-muted-foreground">
                {{ form.images.length }} / {{ maximum }} ·
                {{ __('location.image_hint') }}
            </p>
            <InputError v-for="error in errors" :key="error" :message="error" />
        </FormDialog>
        <DeleteConfirmationDialog
            v-if="selected"
            v-model:open="removeOpen"
            :definition="definition"
            :name="record.name"
            :url="
                removeGallery.url({
                    organization: organization.id,
                    item: record.id,
                    image: selected,
                })
            "
        />
    </section>
</template>
