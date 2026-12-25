import type { DirectorySortOption } from '@/types/ui';

const icons: Readonly<Record<string, string>> = {
    order: 'list-ordered',
    'name-asc': 'arrow-down-a-z',
    'name-desc': 'arrow-down-z-a',
    'code-asc': 'arrow-down-a-z',
    'code-desc': 'arrow-down-z-a',
    'number-asc': 'arrow-down-0-1',
    'number-desc': 'arrow-down-1-0',
    newest: 'calendar-arrow-down',
    oldest: 'calendar-arrow-up',
    'floors-count': 'layers',
    'rooms-count': 'fluent:conference-room-28-filled',
    'equipments-count': 'archive',
    'containers-count': 'box',
    'items-count': 'package',
};

export function directorySortIcon(option?: DirectorySortOption): string {
    return (
        option?.icon ??
        (option ? icons[option.value] : undefined) ??
        'arrow-down-up'
    );
}
