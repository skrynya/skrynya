<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { BackupPreview } from '@/types/backups';
import { backupDate, backupRecordCount } from './backupPresentation';
defineProps<{ preview: BackupPreview }>();
</script>

<template>
    <div
        class="space-y-2 rounded-lg border border-primary/30 bg-primary/5 p-3 text-sm"
    >
        <p class="flex items-center gap-2 font-semibold text-primary">
            <DynamicIcon name="check-circle" class="size-4" />{{
                __('backup.verified')
            }}
        </p>
        <p>
            {{ __('backup.format') }}: {{ preview.version }} ·
            {{ preview.app_version ?? '—' }}
        </p>
        <p>
            {{ __('backup.created_at') }}:
            {{ backupDate(preview.created_at) }}
        </p>
        <p>
            {{ __('backup.records') }}:
            {{ backupRecordCount(preview) }}
        </p>
        <p>
            {{ __('backup.media') }}:
            {{ __('backup.' + (preview.includes_media ? 'yes' : 'no')) }}
        </p>
        <p
            v-if="preview.legacy && preview.legacy_organization"
            class="font-medium"
        >
            {{ __('backup.target_organization') }}:
            {{ preview.legacy_organization }}
        </p>
        <p v-if="preview.private_photos">
            {{ __('backup.private_photos') }}:
            {{ preview.private_photos }}
        </p>
        <p v-if="preview.note" class="break-words">
            {{ preview.note }}
        </p>
    </div>
    <p
        class="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
    >
        {{ __('backup.' + (preview.legacy ? 'legacy_warning' : 'warning')) }}
    </p>
</template>
