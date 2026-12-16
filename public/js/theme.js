(() => {
    const system = matchMedia('(prefers-color-scheme: light)');
    let mode;
    try {
        mode = localStorage.getItem('theme');
    } catch {}
    function apply(value) {
        mode = ['system', 'light', 'dark'].includes(value) ? value : 'dark';
        document.documentElement.dataset.mode = mode;
        const light = mode === 'system' ? system.matches : mode === 'light';
        document.documentElement.dataset.theme = light ? 'light' : 'dark';
        document.querySelector('meta[name="theme-color"]').content = light ? '#ffffff' : '#09090b';
        document
            .querySelectorAll('.themes button[data-mode]')
            .forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mode === mode)));
    }
    apply(mode);
    system.addEventListener('change', () => apply(mode));
    addEventListener('DOMContentLoaded', () => apply(mode));
    document.addEventListener('click', (event) => {
        const button = event.target.closest('.themes button[data-mode]');
        if (!button) return;
        apply(button.dataset.mode);
        try {
            localStorage.setItem('theme', mode);
        } catch {}
    });
    addEventListener('storage', (event) => {
        if (event.key === 'theme') apply(event.newValue);
    });
})();
