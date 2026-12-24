import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';
import { edit as appearance } from '@/routes/appearance';
import type { WorkspaceCopy } from '@/types/workspace';

export function profileMenuLinks(
    copy: Pick<WorkspaceCopy, 'profile' | 'security' | 'appearance'>,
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
