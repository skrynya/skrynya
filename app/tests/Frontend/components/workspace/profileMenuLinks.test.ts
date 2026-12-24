import { describe, expect, it } from 'vite-plus/test';
import { profileMenuLinks } from '@/components/workspace/profileMenuLinks';

const copy = {
    profile: 'Профіль',
    security: 'Безпека',
    appearance: 'Зовнішній вигляд',
};

describe('profile menu navigation', () => {
    it('allows only the profile link before email verification', () => {
        expect(profileMenuLinks(copy, false)).toEqual([
            {
                key: 'profile',
                label: copy.profile,
                icon: 'user-round',
                href: { url: '/settings/profile', method: 'get' },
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
                'appearance',
                copy.appearance,
                { url: '/settings/appearance', method: 'get' },
            ],
        ]);
    });
});
