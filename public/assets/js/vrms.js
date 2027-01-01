(() => {
    function renderIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    renderIcons();

    const app = document.getElementById('vrms-app');
    const toggle = document.querySelector('[data-vrms-sidebar-toggle]');
    if (!app || !toggle) {
        return;
    }

    toggle.addEventListener('click', () => {
        const collapsed = app.classList.toggle('is-sidebar-collapsed');
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.setAttribute('aria-label', collapsed ? 'Perluas navigasi' : 'Ciutkan navigasi');
        toggle.title = collapsed ? 'Perluas navigasi' : 'Ciutkan navigasi';
        const icon = toggle.querySelector('[data-lucide]');
        if (icon) {
            icon.setAttribute('data-lucide', collapsed ? 'panel-left-open' : 'panel-left-close');
            renderIcons();
        }
    });
})();
