<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { download as downloadBackup } from '@/routes/backups';
import type { BackupArchive } from '@/types/backups';
import { backupDate, backupSize } from './backupPresentation';
defineProps<{
    archives: BackupArchive[];
    active: boolean;
    canRestore: boolean;
    canDelete: boolean;
}>();
defineEmits<{
    restore: [archive: BackupArchive];
    remove: [archive: BackupArchive];
}>();
</script>

<template>
    <section class="space-y-3">
        <h2 class="font-semibold">
            {{ __('backup.archives') }} ({{ archives.length }})
        </h2>
        <div
            v-if="!archives.length"
            class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border py-12 text-sm text-muted-foreground"
        >
            <DynamicIcon name="database" class="size-9" />{{
                __('backup.empty')
            }}
        </div>
        <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="archive in archives"
                :key="archive.name"
                class="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm"
            >
                <div class="flex items-start gap-3">
                    <div class="rounded-lg bg-primary/10 p-2 text-primary">
                        <DynamicIcon name="file-archive" class="size-6" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold break-all">
                            {{ archive.name }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ backupDate(archive.modified) }} ·
                            {{ backupSize(archive.bytes) }}
                        </p>
                    </div>
                </div>
                <div
                    class="mt-4 flex flex-wrap gap-2 border-t border-border pt-3"
                >
                    <Button as-child variant="outline" size="sm"
                        ><a :href="downloadBackup.url(archive.name)"
                            ><DynamicIcon name="download" class="size-4" />{{
                                __('backup.download')
                            }}</a
                        ></Button
                    >
                    <Button
                        v-if="canRestore"
                        variant="outline"
                        size="sm"
                        :disabled="active"
                        @click="$emit('restore', archive)"
                        ><DynamicIcon name="rotate-ccw" class="size-4" />{{
                            __('backup.restore')
                        }}</Button
                    >
                    <Button
                        v-if="canDelete"
                        variant="ghost"
                        size="icon"
                        :aria-label="__('backup.delete')"
                        :disabled="active"
                        @click="$emit('remove', archive)"
                        ><DynamicIcon
                            name="trash-2"
                            class="size-4 text-destructive"
                    /></Button>
                </div>
            </article>
        </div>
    </section>
</template>
