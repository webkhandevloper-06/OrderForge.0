'use strict';

(() => {
    const key = 'orderforge-theme';
    const root = document.documentElement;
    try {
        root.dataset.theme = localStorage.getItem(key) === 'light' ? 'light' : 'dark';
    } catch {
        // The default theme still works when storage is unavailable.
    }

    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.querySelector('[data-theme-toggle]');
        if (!toggle) return;
        const update = () => {
            const dark = root.dataset.theme === 'dark';
            toggle.setAttribute('aria-checked', String(dark));
            toggle.querySelector('[data-theme-label]').textContent = dark ? 'Dark' : 'Light';
        };
        toggle.addEventListener('click', () => {
            root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem(key, root.dataset.theme);
            } catch {
                // The theme can still change for this page.
            }
            update();
        });
        update();
        toggle.hidden = false;
    });
})();
