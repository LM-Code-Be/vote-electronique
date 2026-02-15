(() => {
    const setPressed = (el, on) => {
        if (!el) return;
        el.setAttribute('aria-pressed', on ? 'true' : 'false');
    };

    const html = document.documentElement;

    const themeKey = 'vote_theme';
    const contrastKey = 'vote_contrast_high';

    const applyTheme = (theme) => {
        const v = theme === 'dark' ? 'dark' : 'light';
        html.setAttribute('data-bs-theme', v);
        localStorage.setItem(themeKey, v);
        setPressed(document.getElementById('btn-theme-toggle'), v === 'dark');
    };

    const applyContrast = (on) => {
        html.classList.toggle('contrast-high', !!on);
        localStorage.setItem(contrastKey, on ? '1' : '0');
        setPressed(document.getElementById('btn-contrast-toggle'), !!on);
    };

    // Initial state
    const savedTheme = localStorage.getItem(themeKey);
    if (savedTheme) applyTheme(savedTheme);

    const savedContrast = localStorage.getItem(contrastKey);
    if (savedContrast) applyContrast(savedContrast === '1');

    // Wire buttons if present
    document.addEventListener('click', (e) => {
        const t = e.target.closest?.('#btn-theme-toggle, #btn-contrast-toggle');
        if (!t) return;
        e.preventDefault();

        if (t.id === 'btn-theme-toggle') {
            const cur = html.getAttribute('data-bs-theme') || 'light';
            applyTheme(cur === 'dark' ? 'light' : 'dark');
        }
        if (t.id === 'btn-contrast-toggle') {
            const on = html.classList.contains('contrast-high');
            applyContrast(!on);
        }
    });
})();

