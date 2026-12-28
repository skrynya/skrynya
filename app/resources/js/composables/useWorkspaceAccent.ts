import { onBeforeUnmount, watchEffect } from 'vue';
import type { Ref } from 'vue';

export const defaultAccentColor = '#174da6';

export function validAccentColor(value: unknown): value is string {
    return typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value);
}

export function relativeLuminance(color: string): number {
    const channels = [1, 3, 5].map((offset) => {
        const c = Number.parseInt(color.slice(offset, offset + 2), 16) / 255;
        return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return (
        0.2126 * channels[0]! + 0.7152 * channels[1]! + 0.0722 * channels[2]!
    );
}

export function contrastRatio(first: string, second: string): number {
    const light = Math.max(relativeLuminance(first), relativeLuminance(second));
    const dark = Math.min(relativeLuminance(first), relativeLuminance(second));
    return (light + 0.05) / (dark + 0.05);
}

// Choose black or white button text using WCAG relative luminance.
export function accentForeground(color: string): string {
    const luminance = relativeLuminance(color);
    return (luminance + 0.05) / 0.05 > 1.05 / (luminance + 0.05)
        ? '#000000'
        : '#ffffff';
}

// A configured foreground overrides automatic contrast; missing colors inherit the surface.
export function filledColorStyle(
    background?: string | null,
    foreground?: string | null,
) {
    const fill = validAccentColor(background) ? background : undefined;
    const text = validAccentColor(foreground)
        ? foreground
        : fill
          ? accentForeground(fill)
          : undefined;
    return fill || text ? { backgroundColor: fill, color: text } : undefined;
}

// Preserve the signature golden ornament whenever it contrasts with the mark.
export function logoOrnament(color: string): string {
    const gold = '#ffd347';
    const first = relativeLuminance(color);
    const second = relativeLuminance(gold);
    const contrast =
        (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
    return contrast >= 3 ? gold : accentForeground(color);
}

export function useWorkspaceAccent(
    color: Readonly<Ref<string | null | undefined>>,
) {
    function reset() {
        document.documentElement.style.removeProperty(
            '--workspace-custom-accent',
        );
        document.documentElement.style.removeProperty(
            '--workspace-logo-ornament',
        );
        document.documentElement.style.removeProperty(
            '--workspace-custom-foreground',
        );
        document.documentElement.style.removeProperty(
            '--workspace-custom-light-text',
        );
        document.documentElement.style.removeProperty(
            '--workspace-custom-dark-text',
        );
    }
    watchEffect(() => {
        if (typeof document === 'undefined') return;
        if (!validAccentColor(color.value)) {
            reset();
            return;
        }
        document.documentElement.style.setProperty(
            '--workspace-custom-accent',
            color.value,
        );
        document.documentElement.style.setProperty(
            '--workspace-logo-ornament',
            logoOrnament(color.value),
        );
        document.documentElement.style.setProperty(
            '--workspace-custom-foreground',
            accentForeground(color.value),
        );
        document.documentElement.style.setProperty(
            '--workspace-custom-light-text',
            'color-mix(in srgb, ' + color.value + ' 45%, black)',
        );
        document.documentElement.style.setProperty(
            '--workspace-custom-dark-text',
            'color-mix(in srgb, ' + color.value + ' 40%, white)',
        );
    });
    onBeforeUnmount(() => {
        if (typeof document !== 'undefined') reset();
    });
}
