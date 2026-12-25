import { computed, toValue, type MaybeRefOrGetter } from 'vue';
import type { SchemaField } from '@/types/form-schema';

type OptionAvatar = {
    value: string | number;
    icon?: string | null;
    image?: string | null;
};

export function useSchemaOptionAvatars(field: MaybeRefOrGetter<SchemaField>) {
    const configuration = computed(() => {
        const props = toValue(field).props;
        return Array.isArray(props) ? {} : props;
    });
    const fallback = computed(() =>
        typeof configuration.value.optionAvatarFallback === 'string'
            ? configuration.value.optionAvatarFallback
            : null,
    );
    const avatars = computed(() => {
        const entries = configuration.value.optionAvatars;
        if (!Array.isArray(entries)) return new Map<string, OptionAvatar>();
        return new Map(
            entries
                .filter(
                    (entry): entry is OptionAvatar =>
                        entry &&
                        typeof entry === 'object' &&
                        ['string', 'number'].includes(typeof entry.value) &&
                        (entry.icon == null ||
                            typeof entry.icon === 'string') &&
                        (entry.image == null ||
                            typeof entry.image === 'string'),
                )
                .map((entry) => [String(entry.value), entry]),
        );
    });
    const avatar = (option: string | number) =>
        avatars.value.get(String(option));
    return { configuration, fallback, avatar };
}
