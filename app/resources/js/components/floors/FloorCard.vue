<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/floors';
import { show as showLocation } from '@/routes/locations';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import FloorBadges from './FloorBadges.vue';
import type { FloorRow } from '@/types/floors';
defineProps<{ floor: FloorRow; canEdit: boolean; canDelete: boolean }>();
defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <DirectoryImageCard>
        <template v-if="floor.imageHeader" #cover>
            <Link
                :href="
                    show({
                        organization: floor.organizationId,
                        floor: floor.id,
                    })
                "
                class="block h-24 overflow-hidden bg-muted"
            >
                <img
                    :src="floor.imageHeader"
                    alt=""
                    class="size-full object-cover"
                    loading="lazy"
                />
            </Link>
        </template>
        <template #avatar>
            <Link
                :href="
                    show({
                        organization: floor.organizationId,
                        floor: floor.id,
                    })
                "
                class="block"
            >
                <WorkspaceAvatar
                    :image="floor.image"
                    fallback="layers"
                    large
                    cover
                />
            </Link>
        </template>
        <template #title>
            <Link
                :href="
                    show({
                        organization: floor.organizationId,
                        floor: floor.id,
                    })
                "
                class="font-semibold break-words text-card-foreground hover:text-brand"
                >{{ floor.name }}</Link
            >
            <Link
                :href="
                    showLocation({
                        organization: floor.organizationId,
                        location: floor.locationId,
                    })
                "
                class="mt-1 block text-xs text-muted-foreground hover:text-brand"
                >{{ floor.locationName }}</Link
            >
        </template>
        <template #actions
            ><div class="flex items-center gap-1">
                <EntityQrButton
                    v-if="floor.organizationId"
                    compact
                    :organization-id="floor.organizationId"
                    :record="{ type: 'floor', id: floor.id }"
                />
                <DirectoryRowActions
                    :name="floor.name"
                    :editable="canEdit && !!floor.edit"
                    :deletable="canDelete"
                    compact
                    responsive
                    @edit="$emit('edit')"
                    @remove="$emit('remove')"
                />
            </div>
        </template>
        <FloorBadges :floor="floor" />
    </DirectoryImageCard>
</template>
