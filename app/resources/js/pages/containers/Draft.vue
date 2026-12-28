<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import ContainerModal from '@/components/containers/ContainerModal.vue';
import ContainerDraftLine from '@/components/containers/ContainerDraftLine.vue';
import ContainerDraftAttachDialog from '@/components/containers/ContainerDraftAttachDialog.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/items';
import type { ContainerContext, DraftRow } from '@/types/containers';
import type { SchemaField } from '@/types/form-schema';
import { useContainerDraft } from '@/components/containers/useContainerDraft';

const props = defineProps<
    ContainerContext & {
        draftRows: DraftRow[];
        existingContainers: SchemaField['options'];
    }
>();
const page = usePage();
const {
    storageKey,
    lines,
    payload,
    valid,
    open,
    attachOpen,
    busy,
    error,
    attachError,
    showCreate,
    showAttach,
    attach,
    remove,
    clear,
    clearSaved,
} = useContainerDraft(props, () => page.props.auth.user.id);
</script>
<template>
    <Head :title="__('container.draft')" />
    <DirectoryLayout
        :title="__('container.draft')"
        :description="__('container.draft_hint')"
    >
        <template #actions>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <Link :href="organization.url(props.organization.id)">
                        <DynamicIcon name="package-plus" />{{
                            __('container.choose_items')
                        }}
                    </Link>
                </Button>
                <Button
                    v-if="existingContainers.length"
                    variant="outline"
                    :disabled="busy || !valid"
                    @click="showAttach"
                >
                    <DynamicIcon name="package-plus" />{{
                        __('container.attach_existing')
                    }}
                </Button>
                <Button :disabled="busy || !valid" @click="showCreate">
                    <DynamicIcon name="box" />{{
                        __('container.create_from_draft')
                    }}
                </Button>
            </div>
        </template>
        <div v-if="draftRows.length" class="space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium"
                    >{{ __('container.contents') }} ({{
                        draftRows.length
                    }})</span
                >
                <Button variant="ghost" :disabled="busy" @click="clear">
                    <DynamicIcon name="trash-2" />{{
                        __('container.clear_draft')
                    }}
                </Button>
            </div>
            <p v-if="error" role="alert" class="text-sm text-error-text">
                {{ error }}
            </p>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <ContainerDraftLine
                    v-for="row in draftRows"
                    :key="row.id"
                    v-model="lines[row.id]!"
                    :row="row"
                    :busy="busy"
                    @remove="remove(row.id)"
                />
            </div>
        </div>
        <div
            v-else
            class="rounded-xl border border-dashed border-border p-12 text-center text-muted-foreground"
        >
            <DynamicIcon name="package" class="mx-auto mb-3 size-8" />{{
                __('container.draft_empty')
            }}
        </div>
        <ContainerModal
            :key="storageKey"
            v-model:open="open"
            :context="props"
            :draft-lines="payload"
            @success="clearSaved"
        />
        <ContainerDraftAttachDialog
            v-if="existingContainers.length"
            :key="storageKey + ':attach'"
            v-model:open="attachOpen"
            :organization-name="props.organization.name"
            :options="existingContainers"
            :busy="busy"
            :valid="valid"
            :error="attachError"
            @submit="attach"
        />
    </DirectoryLayout>
</template>
