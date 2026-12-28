<script setup lang="ts">
import { computed } from 'vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import { Input } from '@/components/ui/input';
import { __ } from '@/composables/useTranslation';
import type { BackupArchive } from '@/types/backups';
import { useBackupRestore } from './useBackupRestore';
import BackupRestorePreview from './BackupRestorePreview.vue';
import { backupHasMedia, backupKeyHint } from './backupPresentation';
const props = defineProps<{
    selected: BackupArchive | null;
    hasEncryptionKey: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const keyHint = computed(() => backupKeyHint(props.hasEncryptionKey));
const {
    preview,
    inspectError,
    restoration,
    busy,
    submitDisabled,
    chooseFile,
    submit,
} = useBackupRestore(props, open);
function onChooseFile(event: Event) {
    chooseFile((event.target as HTMLInputElement).files?.[0] ?? null);
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="__('backup.restore')"
        :description="selected?.name ?? __('backup.upload')"
        icon="database-zap"
        :cancel-label="__('backup.cancel')"
        :submit-label="__('backup.' + (preview ? 'restore' : 'inspect'))"
        :busy="busy"
        :destructive="!!preview"
        :submit-disabled="submitDisabled"
        wide
        @submit="submit"
    >
        <label v-if="!selected" class="grid gap-2 text-sm"
            >{{ __('backup.file')
            }}<input
                type="file"
                class="w-full rounded-md border border-input bg-background p-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1"
                accept=".zip,application/zip"
                :disabled="!!preview || busy"
                @change="onChooseFile"
        /></label>
        <label class="grid gap-2 text-sm"
            >{{ __('backup.key')
            }}<Input
                v-model="restoration.encryption_key"
                type="password"
                autocomplete="off"
                :disabled="!!preview || busy"
            /><span class="text-xs text-muted-foreground">{{
                keyHint
            }}</span></label
        >
        <p v-if="inspectError" class="text-sm text-destructive">
            {{ inspectError }}
        </p>
        <template v-if="preview">
            <BackupRestorePreview :preview="preview" />
            <label
                v-if="backupHasMedia(preview)"
                class="flex items-center gap-2 text-sm"
                ><input
                    v-model="restoration.restore_media"
                    type="checkbox"
                    class="size-4 accent-primary"
                />{{
                    __(
                        'backup.' +
                            (preview.legacy
                                ? 'legacy_restore_media'
                                : 'restore_media'),
                    )
                }}</label
            >
            <label
                v-if="
                    preview.legacy &&
                    restoration.restore_media &&
                    preview.remote_media_origins.length
                "
                class="grid gap-2 text-sm"
            >
                {{ __('backup.remote_media_source') }}
                <select
                    v-model="restoration.remote_media_origin"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                >
                    <option value="">
                        {{ __('backup.remote_media_skip') }}
                    </option>
                    <option
                        v-for="origin in preview.remote_media_origins"
                        :key="origin"
                        :value="origin"
                    >
                        {{ origin }}
                    </option>
                </select>
                <span class="text-xs text-muted-foreground">{{
                    __('backup.remote_media_hint')
                }}</span>
            </label>
            <label class="grid gap-2 text-sm"
                >{{ __('backup.password')
                }}<Input
                    v-model="restoration.password"
                    type="password"
                    autocomplete="current-password"
            /></label>
            <label class="flex items-start gap-2 text-sm"
                ><input
                    v-model="restoration.confirm"
                    type="checkbox"
                    class="mt-1 size-4 shrink-0 accent-primary"
                />{{
                    __(
                        'backup.' +
                            (preview.legacy ? 'legacy_confirm' : 'confirm'),
                    )
                }}</label
            >
        </template>
        <p
            v-for="(error, key) in restoration.errors"
            :key="key"
            class="text-sm text-destructive"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
