<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import AccessRoleSummary from './AccessRoleSummary.vue';
import AccessUserSummary from './AccessUserSummary.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import type { AccessKind, AccessRow } from '@/types/access';

const props = defineProps<{ kind: AccessKind; row: AccessRow }>();
defineEmits<{ edit: [row: AccessRow]; remove: [row: AccessRow] }>();

const icon = computed(() => {
    switch (props.kind) {
        case 'users':
            return 'user-round';
        case 'roles':
            return props.row.icon || 'shield-check';
        case 'permissions':
            return 'key-round';
    }
});
</script>

<template>
    <article
        class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-700/60 dark:bg-gray-800"
    >
        <div class="flex flex-wrap items-start gap-3">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-brand-tint/20 bg-brand-tint/10 text-brand"
            >
                <DynamicIcon :name="icon" class="size-5" />
            </div>

            <div class="min-w-0 flex-1">
                <h2
                    class="font-semibold break-words text-gray-800 dark:text-gray-100"
                >
                    {{ row.name }}
                </h2>
                <p
                    v-if="row.email"
                    class="text-sm break-all text-muted-foreground"
                >
                    {{ row.email }}
                </p>
                <AccessRoleSummary
                    v-if="kind === 'roles'"
                    :permissions-count="row.permissionsCount ?? 0"
                    :users-count="row.usersCount ?? 0"
                />
                <AccessUserSummary
                    v-else
                    :roles="row.roles"
                    :verified="row.verified"
                    :show-verification="kind === 'users'"
                />
            </div>

            <DirectoryRowActions
                :name="row.name"
                :editable="row.editable"
                :deletable="row.deletable"
                @edit="$emit('edit', row)"
                @remove="$emit('remove', row)"
            />
        </div>
    </article>
</template>
