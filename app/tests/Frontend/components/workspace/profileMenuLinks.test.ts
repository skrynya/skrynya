import { describe, expect, it } from 'vite-plus/test';
import { profileMenuLinks } from '@/components/workspace/profileMenuLinks';

const copy = {
    profile: 'Профіль',
    security: 'Безпека',
    appearance: 'Зовнішній вигляд',
    mobile_tokens: 'Мобільні пристрої',
};

describe('profile menu navigation', () => {
    it('allows profile and mobile access revocation before email verification', () => {
        expect(profileMenuLinks(copy, false)).toEqual([
            {
                key: 'profile',
                label: copy.profile,
                icon: 'user-round',
                href: { url: '/settings/profile', method: 'get' },
            },
            {
                key: 'mobile_tokens',
                label: copy.mobile_tokens,
                icon: 'smartphone',
                href: { url: '/settings/mobile-tokens', method: 'get' },
            },
        ]);
    });

    it('exposes the verified user settings with localized labels and GET routes', () => {
        expect(
            profileMenuLinks(copy, true).map(({ key, label, href }) => [
                key,
                label,
                href,
            ]),
        ).toEqual([
            [
                'profile',
                copy.profile,
                { url: '/settings/profile', method: 'get' },
            ],
            [
                'security',
                copy.security,
                { url: '/settings/security', method: 'get' },
            ],
            [
                'mobile_tokens',
                copy.mobile_tokens,
                { url: '/settings/mobile-tokens', method: 'get' },
            ],
            [
                'appearance',
                copy.appearance,
                { url: '/settings/appearance', method: 'get' },
            ],
        ]);
    });
});
