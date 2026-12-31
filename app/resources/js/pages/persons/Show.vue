<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import EntityInformationField from '@/components/directory/EntityInformationField.vue';
import PersonModal from '@/components/persons/PersonModal.vue';
import { __ } from '@/composables/useTranslation';
import { index, organization } from '@/routes/persons';
import type { PersonDetails } from '@/types/persons';
import type { EntityDetailsConfig } from '@/types/entity-pages';

const props = defineProps<PersonDetails>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'persons', href: index() }] },
});
const open = ref(false);
watch([() => props.organization.id, () => props.record.id], () => {
    open.value = false;
});
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.name,
    backLabel: __('person.title'),
    backHref: organization.url(props.organization.id),
    hero: {
        image: props.record.image,
        fallback: 'user-round',
        avatarCover: true,
    },
    actions: { canEdit: props.canEdit, canDelete: false },
    sections: props.sectionNavigation.length
        ? { kind: 'related', data: props }
        : undefined,
}));
</script>

<template>
    <EntityDetailsPage :config="config" @edit="open = true">
        <template #before>
            <dl
                class="grid gap-4 rounded-xl border border-border bg-card p-4 sm:grid-cols-3"
            >
                <template v-for="(value, key) in record.names" :key="key">
                    <EntityInformationField
                        v-if="value"
                        :label="__('person.' + key)"
                        :value="value"
                        icon="user-round"
                    />
                </template>
            </dl>
        </template>
        <template #dialogs
            ><PersonModal v-model:open="open" :context="props" :row="record"
        /></template>
    </EntityDetailsPage>
</template>
