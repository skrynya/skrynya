import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ItemInformationField from '@/components/directory/EntityInformationField.vue';
vi.mock('@/components/CountryFlag.vue', () => ({
    default: {
        props: ['code'],
        setup: (props: { code: string }) => () =>
            h('span', { 'data-flag': props.code }),
    },
}));
const render = (props: InstanceType<typeof ItemInformationField>['$props']) =>
    renderToString(
        createSSRApp({ render: () => h(ItemInformationField, props) }),
    );
it('uses the same field geometry with brand icon or localized country flag', async () => {
    const brand = await render({
        label: 'Бренд',
        value: 'Apple',
        icon: 'award',
        avatar: { icon: 'apple', color: '#445566', image: null },
    });
    expect(brand).toContain('style="color:#445566;"');
    expect(brand).toContain('bg-transparent');
    expect(brand).toContain('Apple');
    const country = await render({
        label: 'Країна',
        value: 'Ізраїль',
        icon: 'globe',
        flag: 'IL',
    });
    expect(country).toContain('data-flag="IL"');
    expect(country).toContain('Ізраїль');
    for (const html of [brand, country]) {
        expect(html).toContain('items-start gap-2.5');
        expect(html).toContain('<dt class="text-muted-foreground">');
    }
    const logo = await render({
        label: 'Бренд',
        value: 'Apple',
        icon: 'award',
        avatar: { icon: 'apple', color: '#445566', image: '/brands/logo' },
    });
    expect(logo).toContain('src="/brands/logo"');
});

it('uses configured foreground for decorated choice text and icon, and automatic contrast otherwise', async () => {
    const html = await render({
        label: 'Platform',
        value: 'Console, Mobile',
        icon: 'layers',
        options: [
            {
                value: 'console',
                label: 'Console',
                icon: 'gamepad-2',
                color: '#123456',
                foregroundColor: '#abcdef',
            },
            {
                value: 'mobile',
                label: 'Mobile',
                icon: 'smartphone',
                color: '#ffffff',
                foregroundColor: null,
            },
        ],
    });
    expect(html).toContain('background-color:#123456;color:#abcdef');
    expect(html).toContain('background-color:#ffffff;color:#000000');
    expect(html).toContain('lucide-gamepad-2');
    expect(html).toContain('Console');
    expect(html).toContain('Mobile');
});
