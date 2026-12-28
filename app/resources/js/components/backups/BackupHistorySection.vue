<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { BackupRun } from '@/types/backups';
import { backupDate } from './backupPresentation';
defineProps<{ runs: BackupRun[] }>();
</script>

<template>
    <section v-if="runs.length" class="space-y-3">
        <h2 class="font-semibold">{{ __('backup.history') }}</h2>
        <div
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <div
                v-for="run in runs"
                :key="run.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4 text-sm"
            >
                <div class="min-w-0">
                    <p class="font-medium">
                        {{
                            __(
                                'backup.' +
                                    (run.key === 'backups.create'
                                        ? 'create'
                                        : 'restore'),
                            )
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ backupDate(run.created_at) }}
                    </p>
                    <p v-if="run.message" class="text-xs text-muted-foreground">
                        {{ run.message }}
                    </p>
                    <template
                        v-if="Array.isArray(run.result?.organization_ids)"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ __('backup.imported_organizations') }}:
                            {{ run.result.organization_ids.length }} ·
                            {{ __('backup.private_photos') }}:
                            {{ run.result.private_photos ?? 0 }} ·
                            {{ __('backup.restored_media') }}:
                            {{ run.result.media_count ?? 0 }}
                            <template
                                v-if="run.result.reused_references != null"
                            >
                                · {{ __('backup.reused_references') }}:
                                {{ run.result.reused_references }}</template
                            >
                        </p>
                        <p
                            v-if="Number(run.result.media_unavailable) > 0"
                            class="text-xs text-muted-foreground"
                        >
                            {{ __('backup.missing_media') }}:
                            {{ run.result.media_unavailable }}
                        </p>
                    </template>
                </div>
                <span
                    class="rounded-full bg-muted px-3 py-1 text-xs"
                    :class="{
                        'text-destructive': run.status === 'failed',
                        'text-primary': run.status === 'completed',
                    }"
                    >{{ __('backup.' + run.status) }}</span
                >
            </div>
        </div>
    </section>
</template>
