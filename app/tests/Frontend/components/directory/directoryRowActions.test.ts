import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@/components/ui/dropdown-menu', () => {
    const wrapper = {
        setup:
            (_: unknown, { slots }: any) =>
            () =>
                h('div', slots.default?.()),
    };
    return {
        DropdownMenu: wrapper,
        DropdownMenuTrigger: wrapper,
        DropdownMenuContent: wrapper,
        DropdownMenuItem: wrapper,
    };
});
it('renders the two additional actions with edit and delete in the same menu, without extra inline buttons', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(DirectoryRowActions, {
                    editable: true,
                    deletable: true,
                    responsive: true,
                    additionalActions: [
                        {
                            key: 'container',
                            label: 'Add to container',
                            icon: 'box',
                        },
                        { key: 'room', label: 'Place in room', icon: 'house' },
                    ],
                }),
        }),
    );
    expect(html).toContain('Add to container');
    expect(html).toContain('Place in room');
    expect(html).toContain('access.edit');
    expect(html).toContain('access.delete');
    expect(html).not.toContain('@min-[36rem]:flex');
    expect(html.match(/Add to container/g)).toHaveLength(1);
});
