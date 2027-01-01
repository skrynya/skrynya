<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { ROOM_ICON } from './roomIcon';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/rooms';
import { show as showFloor } from '@/routes/floors';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import RoomBadges from './RoomBadges.vue';
import type { RoomRow } from '@/types/rooms';
const props = defineProps<{
    room: RoomRow;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: []; remove: [] }>();
const href = computed(() =>
    show({ organization: props.room.organizationId, room: props.room.id }),
);
</script>
<template>
    <DirectoryImageCard :active="room.isActive">
        <template v-if="room.imageHeader" #cover>
            <Link :href="href" class="block h-24 overflow-hidden bg-muted">
                <img
                    :src="room.imageHeader"
                    alt=""
                    class="size-full object-cover"
                    loading="lazy"
                />
            </Link>
        </template>
        <template #avatar>
            <Link :href="href" class="block">
                <WorkspaceAvatar
                    :image="room.image"
                    :icon="room.icon"
                    :fallback="ROOM_ICON"
                    large
                    cover
                />
            </Link>
        </template>
        <template #title>
            <Link
                :href="href"
                class="font-semibold break-words text-card-foreground hover:text-brand"
                >{{ room.name }}</Link
            >
            <Link
                :href="
                    showFloor({
                        organization: room.organizationId,
                        floor: room.floorId,
                    })
                "
                class="mt-1 block text-xs text-muted-foreground hover:text-brand"
                >{{ room.locationName }} · {{ room.floorName }}</Link
            >
        </template>
        <template #actions
            ><div class="flex items-center gap-1">
                <EntityQrButton
                    v-if="room.organizationId"
                    compact
                    :organization-id="room.organizationId"
                    :record="{ type: 'room', id: room.id }"
                />
                <DirectoryRowActions
                    :name="room.name"
                    :editable="canEdit && !!room.edit"
                    :deletable="canDelete"
                    compact
                    responsive
                    @edit="$emit('edit')"
                    @remove="$emit('remove')"
                />
            </div>
        </template>
        <RoomBadges :room="room" />
        <p
            v-if="room.description"
            class="hidden text-sm text-muted-foreground @min-[36rem]:line-clamp-2"
        >
            {{ room.description }}
        </p>
    </DirectoryImageCard>
</template>
