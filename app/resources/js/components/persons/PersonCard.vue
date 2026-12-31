<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import type { PersonRow } from '@/types/persons';

defineProps<{ row: PersonRow; editable: boolean }>();
defineEmits<{ edit: [] }>();
</script>

<template>
    <DirectoryImageCard>
        <template #avatar
            ><WorkspaceAvatar
                :image="row.image"
                fallback="user-round"
                size="large"
                cover
        /></template>
        <template #title
            ><Link
                :href="row.href"
                class="block min-w-0 font-semibold break-words hover:text-brand"
                >{{ row.name }}</Link
            ></template
        >
        <template v-if="editable" #actions
            ><DirectoryRowActions
                :name="row.name"
                editable
                :deletable="false"
                responsive
                @edit="$emit('edit')"
        /></template>
    </DirectoryImageCard>
</template>
