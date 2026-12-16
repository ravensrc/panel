import { useSyncExternalStore } from 'react';

function subscribe(update: () => void) {
    const observer = new MutationObserver(update);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    return () => observer.disconnect();
}

export default function useLightTheme() {
    return useSyncExternalStore(subscribe, () => document.documentElement.dataset.theme === 'light');
}
