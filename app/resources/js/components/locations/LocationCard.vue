<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslation } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import LocationBadges from './LocationBadges.vue';
import { show } from '@/routes/locations';
import type { LocationRow } from '@/types/locations';

const props = defineProps<{
    location: LocationRow;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: []; remove: [] }>();
const { __, currentLocale } = useTranslation();
const href = computed(() =>
    show({
        organization: props.location.organizationId,
        location: props.location.id,
    }),
);
const timestamps = computed(() =>
    [
        {
            key: 'created_at',
            value: props.location.createdAt,
            icon: 'calendar',
        },
        { key: 'updated_at', value: props.location.updatedAt, icon: 'clock' },
    ]
        .filter(({ value }) => value !== null)
        .map(({ key, value, icon }) => ({
            key,
            icon,
            text: new Intl.DateTimeFormat(currentLocale.value, {
                dateStyle: 'medium',
            }).format(new Date(value!)),
        })),
);
</script>

<template>
    <DirectoryImageCard :active="location.isActive">
        <template v-if="location.imageHeader" #cover>
            <Link :href="href" class="block h-24 overflow-hidden bg-muted">
                <img
                    :src="location.imageHeader"
                    alt=""
                    class="size-full object-cover"
                    loading="lazy"
                />
            </Link>
        </template>
        <template #avatar>
            <Link
                :href="href"
                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-tint/20 bg-brand-tint/10 text-brand"
            >
                <img
                    v-if="location.image"
                    :src="location.image"
                    alt=""
                    class="size-full object-cover"
                    loading="lazy"
                />
                <DynamicIcon
                    v-else
                    :name="location.icon"
                    fallback="map-pin"
                    class="size-8"
                />
            </Link>
        </template>
        <template #title>
            <Link
                :href="href"
                class="font-semibold break-words text-card-foreground hover:text-brand"
                >{{ location.name }}</Link
            >
        </template>
        <template #actions
            ><div class="flex items-center gap-1">
                <EntityQrButton
                    v-if="location.organizationId"
                    compact
                    :organization-id="location.organizationId"
                    :record="{ type: 'location', id: location.id }"
                />
                <DirectoryRowActions
                    :name="location.name"
                    :editable="canEdit && !!location.edit"
                    :deletable="canDelete"
                    compact
                    responsive
                    @edit="$emit('edit')"
                    @remove="$emit('remove')"
                />
            </div>
        </template>
        <LocationBadges :location="location" hide-code-on-narrow />
        <p
            v-if="location.address"
            class="flex items-start gap-2 text-xs text-muted-foreground"
        >
            <DynamicIcon name="map-pin" class="mt-0.5 size-3.5 shrink-0" />
            <span class="min-w-0 break-words">{{ location.address }}</span>
        </p>
        <p
            v-if="location.description"
            class="hidden text-sm text-muted-foreground @min-[36rem]:line-clamp-2"
        >
            {{ location.description }}
        </p>
        <div
            v-if="timestamps.length"
            class="hidden flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground @min-[36rem]:flex"
        >
            <span
                v-for="time in timestamps"
                :key="time.key"
                class="inline-flex items-center gap-2"
            >
                <DynamicIcon :name="time.icon" class="size-3.5 shrink-0" />{{
                    __('location.' + time.key)
                }}: {{ time.text }}
            </span>
        </div>
    </DirectoryImageCard>
</template>
