<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { BackupPageProps } from '@/types/backups';
import BackupArchiveSection from '@/components/backups/BackupArchiveSection.vue';
import BackupHistorySection from '@/components/backups/BackupHistorySection.vue';
import BackupCreateDialog from '@/components/backups/BackupCreateDialog.vue';
import BackupRestoreDialog from '@/components/backups/BackupRestoreDialog.vue';
import BackupDeleteDialog from '@/components/backups/BackupDeleteDialog.vue';
import { backupKeyHint } from '@/components/backups/backupPresentation';
import { useBackupDirectory } from '@/components/backups/useBackupDirectory';

const props = defineProps<BackupPageProps>();
const {
    active,
    createOpen,
    restoreOpen,
    deleteOpen,
    restoreArchive,
    deleteArchive,
    openRestore,
    remove,
} = useBackupDirectory(props);
</script>

<template>
    <Head :title="__('backup.title')" />
    <DirectoryLayout
        :title="__('backup.title')"
        :description="__('backup.description')"
    >
        <template #actions>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="canRestore"
                    variant="outline"
                    :disabled="active"
                    @click="openRestore(null)"
                >
                    <DynamicIcon name="upload" class="size-4" />{{
                        __('backup.upload')
                    }}
                </Button>
                <Button
                    v-if="canCreate"
                    :disabled="active"
                    @click="createOpen = true"
                >
                    <DynamicIcon name="database-backup" class="size-4" />{{
                        __('backup.create')
                    }}
                </Button>
            </div>
        </template>
        <div class="space-y-5">
            <div
                v-if="!hasEncryptionKey"
                class="flex items-start gap-3 rounded-xl border border-border bg-card p-4 text-sm"
            >
                <DynamicIcon
                    name="shield-alert"
                    class="size-5 shrink-0 text-amber-600"
                />{{ backupKeyHint(hasEncryptionKey) }}
            </div>
            <BackupArchiveSection
                :archives="archives"
                :active="active"
                :can-restore="canRestore"
                :can-delete="canDelete"
                @restore="openRestore"
                @remove="remove"
            />
            <BackupHistorySection :runs="runs" />
        </div>
    </DirectoryLayout>
    <BackupCreateDialog
        v-model:open="createOpen"
        :has-encryption-key="hasEncryptionKey"
    />
    <BackupRestoreDialog
        v-model:open="restoreOpen"
        :selected="restoreArchive"
        :has-encryption-key="hasEncryptionKey"
    />
    <BackupDeleteDialog v-model:open="deleteOpen" :selected="deleteArchive" />
</template>
