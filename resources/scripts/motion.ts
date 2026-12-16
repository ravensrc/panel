export const transition = { duration: 0.18, ease: [0.2, 0.75, 0.25, 1] as const };
export const surface = {
    initial: { opacity: 0, y: 5, scale: 0.99 },
    animate: { opacity: 1, y: 0, scale: 1 },
    exit: { opacity: 0, y: 3, scale: 0.99 },
    transition,
};
export function reveal(element: HTMLElement | null) {
    if (!element?.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    return element.animate(
        [
            { opacity: 0.55, transform: 'translateY(4px)' },
            { opacity: 1, transform: 'none' },
        ],
        { duration: 180, easing: 'cubic-bezier(.2,.75,.25,1)' }
    );
}
export function restoreNavigation(nav: HTMLElement, key: string) {
    const id = 'raven:nav:' + key;
    try {
        const [x, y] = JSON.parse(sessionStorage.getItem(id) || '[0,0]');
        nav.scrollLeft = x;
        nav.scrollTop = y;
    } catch {
        /* Storage can be unavailable in private windows. */
    }
    const active = nav.querySelector<HTMLElement>('a.active,[aria-current=page]');
    if (active) {
        const box = nav.getBoundingClientRect(),
            item = active.getBoundingClientRect();
        if (item.left < box.left || item.right > box.right) nav.scrollLeft += item.left - box.left - 8;
        if (item.top < box.top || item.bottom > box.bottom) nav.scrollTop += item.top - box.top - 8;
    }
    const save = () => {
        try {
            sessionStorage.setItem(id, JSON.stringify([nav.scrollLeft, nav.scrollTop]));
        } catch {
            /* Storage can be unavailable in private windows. */
        }
    };
    nav.addEventListener('scroll', save, { passive: true });
    return () => nav.removeEventListener('scroll', save);
}
