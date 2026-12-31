<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { __ } from '@/composables/useTranslation';
import { show } from '@/routes/vehicles';
import type { VehicleRow } from '@/types/vehicles';
const props = defineProps<{
    row: VehicleRow;
    organization: number;
    canEdit: boolean;
}>();
defineEmits<{ edit: [] }>();
const href = computed(() =>
    show({ organization: props.organization, vehicle: props.row.id }),
);
</script>
<template>
    <DirectoryImageCard>
        <template v-if="row.image_header" #cover
            ><Link :href="href" :aria-label="row.name"
                ><img
                    :src="row.image_header"
                    class="h-24 w-full object-cover"
                    alt=""
                    loading="lazy" /></Link
        ></template>
        <template #avatar
            ><Link :href="href" :aria-label="row.name"
                ><WorkspaceAvatar
                    :image="row.image"
                    :icon="row.icon"
                    fallback="car"
                    large
                    cover /></Link
        ></template>
        <template #title
            ><Link
                :href="href"
                class="font-semibold break-words text-card-foreground hover:text-brand"
                >{{ row.name }}</Link
            >
            <p v-if="row.brandName" class="text-sm text-muted-foreground">
                {{ row.brandName }}
            </p></template
        >
        <template v-if="canEdit && row.edit" #actions
            ><DirectoryRowActions
                :name="row.name"
                editable
                compact
                responsive
                @edit="$emit('edit')"
        /></template>
        <p v-if="row.registration_plate" class="text-sm">
            {{ __('vehicle.plate') }}: {{ row.registration_plate }}
        </p>
        <p v-if="row.roomName" class="text-sm text-muted-foreground">
            {{ __('vehicle.parking') }}: {{ row.roomName }}
        </p>
    </DirectoryImageCard>
</template>
