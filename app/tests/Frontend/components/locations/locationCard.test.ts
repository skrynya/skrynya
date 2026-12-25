import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import LocationCard from '@/components/locations/LocationCard.vue';
import type { LocationRow } from '@/types/locations';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    useTranslation: () => ({
        __: (key: string) => key,
        currentLocale: ref('en'),
    }),
}));

const location: LocationRow = {
    id: 1,
    organizationId: 2,
    name: 'Home',
    code: 'HOME_CODE',
    type: 'external',
    icon: 'house',
    address: 'Address',
    description: 'Description',
    isActive: true,
    image: '/photo.webp',
    imageHeader: '/cover.webp',
    floorsCount: 1,
    roomsCount: 0,
    createdAt: '2026-12-24T10:00:00Z',
    updatedAt: null,
    edit: { values: {}, translations: {} },
};

function renderCard(
    canEdit: boolean,
    canDelete: boolean,
    cover = true,
    active = true,
) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(LocationCard, {
                    location: {
                        ...location,
                        isActive: active,
                        imageHeader: cover ? location.imageHeader : null,
                    },
                    canEdit,
                    canDelete,
                }),
        }),
    );
}

describe('responsive location card', () => {
    it('uses a full-width details row and condenses secondary metadata and actions', async () => {
        const html = await renderCard(true, true);
        expect(html).toContain('col-span-full row-start-2');
        expect(html).toContain('@min-[36rem]:inline-flex');
        expect(html).toContain('HOME_CODE');
        expect(html).toContain('@min-[36rem]:line-clamp-2');
        expect(html).toContain('aria-label="common_ui.more_actions: Home"');
        expect(html).toContain('aria-label="access.edit: Home"');
        expect(html).toContain('aria-label="access.delete: Home"');
        expect(html).not.toContain('location.add_floor');
        expect(html).toContain('location.floors');
        expect(html).toContain('location.rooms');
    });

    it('overlaps the cover with the avatar only when a cover is present', async () => {
        const withCover = await renderCard(true, true);
        const withoutCover = await renderCard(true, true, false);
        expect(withCover).toContain('-mt-10');
        expect(withCover).toContain('ring-4 ring-card');
        expect(withoutCover).not.toContain('-mt-10');
        expect(withoutCover).not.toContain('/cover.webp');
    });

    it('shows distinct states without disabling inactive record actions', async () => {
        const active = await renderCard(true, true);
        const inactive = await renderCard(true, true, true, false);
        expect(active).toContain('data-entity-active="true"');
        expect(inactive).toContain('data-entity-active="false"');
        expect(inactive).toContain('data-entity-status="inactive"');
        expect(inactive).toContain('location.inactive');
        expect(inactive).toContain('entity-state-media');
        expect(inactive).toContain('aria-label="access.edit: Home"');
    });

    it('does not offer actions to a viewer lacking edit and delete permissions', async () => {
        const html = await renderCard(false, false);
        expect(html).not.toContain('common_ui.more_actions');
        expect(html).not.toContain('access.edit');
        expect(html).not.toContain('access.delete');
    });
});
