<script setup lang="ts">
import { computed } from 'vue';
import DetailListSection from '@/components/directory/DetailListSection.vue';
import EntitySectionCard from '@/components/directory/EntitySectionCard.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import LocationBadges from '@/components/locations/LocationBadges.vue';
import { show as showLocation } from '@/routes/locations';
import type {
    OrganizationCopy,
    OrganizationDetail,
    OrganizationList,
    OrganizationLocation,
} from '@/types/organizations';

const props = defineProps<{
    organization: OrganizationDetail;
    locations: OrganizationList<OrganizationLocation> | null;
    canViewLocations: boolean;
    copy: OrganizationCopy;
}>();
const rows = computed(() =>
    (props.locations?.data ?? []).map((location) => ({
        ...location,
        roomsCount: null,
        href: showLocation.url({
            organization: props.organization.id,
            location: location.id,
        }),
    })),
);
</script>

<template>
    <div class="space-y-6">
        <section class="space-y-2">
            <h2 class="text-xl font-bold">{{ copy.overview }}</h2>
            <p
                class="text-sm leading-relaxed break-words whitespace-pre-wrap text-muted-foreground"
            >
                {{ organization.displayDescription || copy.no_description }}
            </p>
        </section>
        <DetailListSection
            :title="copy.locations"
            icon="map-pin"
            :count="locations?.total"
            :empty="!rows.length"
            :empty-label="
                canViewLocations
                    ? copy.locations_empty
                    : copy.locations_forbidden
            "
            :page="locations ?? undefined"
            :previous="copy.previous"
            :next="copy.next"
            :page-label="copy.page"
            embedded
            grid
        >
            <EntitySectionCard
                v-for="row in rows"
                :key="row.id"
                :row="row"
                fallback="map-pin"
            >
                <template #details>
                    <LocationBadges :location="row" />
                </template>
            </EntitySectionCard>
            <template #empty>
                <div
                    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border bg-card px-5 py-10 text-center"
                >
                    <WorkspaceAvatar
                        :icon="canViewLocations ? 'map-pin' : 'lock-keyhole'"
                        fallback="map-pin"
                        size="card"
                    />
                    <p class="text-sm text-muted-foreground">
                        {{
                            canViewLocations
                                ? copy.locations_empty
                                : copy.locations_forbidden
                        }}
                    </p>
                </div>
            </template>
        </DetailListSection>
    </div>
</template>
