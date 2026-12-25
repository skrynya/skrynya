import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntitySectionCard from '@/components/directory/EntitySectionCard.vue';
import FloorCard from '@/components/floors/FloorCard.vue';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import type { FloorRow } from '@/types/floors';
import ReferenceCard from '@/components/system-settings/ReferenceCard.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

describe('activity styling across directories', () => {
    it('leaves an actual floor card neutral when the active prop is omitted', async () => {
        const floor: FloorRow = {
            id: 1,
            organizationId: 2,
            locationId: 3,
            locationName: 'Warehouse',
            name: 'First floor',
            number: 1,
            image: null,
            imageHeader: null,
            roomsCount: 0,
            equipmentsCount: 0,
            containersCount: 0,
            createdAt: null,
            updatedAt: null,
        };
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(FloorCard, { floor, canEdit: false, canDelete: false }),
            }),
        );
        expect(html).not.toContain('data-entity-active=');
        expect(html).not.toContain('data-entity-status=');
    });

    it('distinguishes explicitly active and inactive from omitted card status', async () => {
        const render = (active?: boolean) =>
            renderToString(
                createSSRApp({
                    render: () =>
                        h(
                            DirectoryImageCard,
                            active === undefined ? {} : { active },
                        ),
                }),
            );
        expect(await render()).not.toContain('data-entity-active=');
        expect(await render(true)).toContain('data-entity-active="true"');
        expect(await render(false)).toContain('data-entity-active="false"');
    });

    it('marks related rows only when their entity explicitly supports activity', async () => {
        const render = (isActive?: boolean) =>
            renderToString(
                createSSRApp({
                    render: () =>
                        h(EntitySectionCard, {
                            row: {
                                id: 1,
                                name: 'Room',
                                href: '/rooms/1/2',
                                isActive,
                            },
                            fallback: 'house',
                        }),
                }),
            );
        const inactive = await render(false);
        expect(inactive).toContain('data-entity-active="false"');
        expect(inactive).toContain('data-entity-status="inactive"');
        expect(inactive).toContain('href="/rooms/1/2"');
        expect(await render()).not.toContain('data-entity-active=');
    });

    it('uses activity styling in reference cards without affecting references without status', async () => {
        const render = (active?: boolean) =>
            renderToString(
                createSSRApp({
                    render: () =>
                        h(ReferenceCard, {
                            row: { id: 1, name: 'Reference', active },
                            icons: false,
                            canEdit: false,
                            canDelete: false,
                        }),
                }),
            );
        expect(await render(true)).toContain('data-entity-active="true"');
        expect(await render(false)).toContain('data-entity-active="false"');
        expect(await render()).not.toContain('data-entity-active=');
    });
});
