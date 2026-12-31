/**
 * Whether the page runs as an installed web app (iOS "Add to Home Screen" or a PWA).
 */
export function isStandaloneApp(): boolean {
    if (typeof window === 'undefined') return false;

    return (
        Boolean(
            (window.navigator as Navigator & { standalone?: boolean })
                .standalone,
        ) || window.matchMedia('(display-mode: standalone)').matches
    );
}

export function isIosDevice(): boolean {
    if (typeof navigator === 'undefined') return false;

    return (
        /iPad|iPhone|iPod/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
    );
}
