import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';
import { edit as appearance } from '@/routes/appearance';
import { index as mobileTokens } from '@/routes/mobile-tokens';
import type { WorkspaceCopy } from '@/types/workspace';

export function profileMenuLinks(
    copy: Pick<
        WorkspaceCopy,
        'profile' | 'security' | 'appearance' | 'mobile_tokens'
    >,
    verified: boolean,
) {
    return [
        {
            key: 'profile',
            label: copy.profile,
            icon: 'user-round',
            href: profile(),
        },
        ...(verified
            ? [
                  {
                      key: 'security',
                      label: copy.security,
                      icon: 'shield-check',
                      href: security(),
                  },
              ]
            : []),
        {
            key: 'mobile_tokens',
            label: copy.mobile_tokens,
            icon: 'smartphone',
            href: mobileTokens(),
        },
        ...(verified
            ? [
                  {
                      key: 'appearance',
                      label: copy.appearance,
                      icon: 'palette',
                      href: appearance(),
                  },
              ]
            : []),
    ];
}
