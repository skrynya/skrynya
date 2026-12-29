import type { ContainerDetailProps } from '@/types/containers';
import type { NavigationEntry } from '@/types/ui';

type NavigationData = Pick<
    ContainerDetailProps,
    | 'canViewItems'
    | 'canAddContents'
    | 'activeSection'
    | 'allItemsCount'
    | 'canVisualize'
> & {
    record: Pick<
        ContainerDetailProps['record'],
        'href' | 'itemsCount' | 'childrenCount'
    >;
};

export function containerDetailNavigation(
    props: NavigationData,
    translate: (key: string) => string,
) {
    const entries: NavigationEntry[] = [];
    const actions: NavigationEntry[] = [];
    function entry(
        key: string,
        label: string,
        icon: string,
        count?: number,
    ): NavigationEntry {
        return {
            key,
            label: translate(label),
            icon,
            href:
                key === 'overview'
                    ? props.record.href
                    : props.record.href +
                      (props.record.href.includes('?') ? '&' : '?') +
                      'section=' +
                      key,
            ...(count ? { count } : {}),
        };
    }
    entries.push(entry('overview', 'container.information', 'info'));
    if (props.canViewItems) {
        const count = props.record.itemsCount ?? 0;
        if (
            count > 0 ||
            (props.canAddContents && props.activeSection === 'contents')
        ) {
            entries.push(
                entry('contents', 'container.contents', 'package', count),
            );
        } else if (props.canAddContents) {
            actions.push(
                entry('contents', 'container.add_contents', 'package-plus'),
            );
        }
    }
    if (props.record.childrenCount > 0) {
        entries.push(
            entry(
                'children',
                'container.children',
                'boxes',
                props.record.childrenCount,
            ),
        );
        if (props.canViewItems && (props.allItemsCount ?? 0) > 0) {
            entries.push(
                entry(
                    'all_contents',
                    'container.all_contents',
                    'layers',
                    props.allItemsCount ?? 0,
                ),
            );
        }
    }
    if (props.canVisualize)
        entries.push(entry('layout', 'container.layout', 'box'));
    return { entries, actions };
}
