// Dijalankan di head sebelum panel tampil. Preferensi portal karyawan tetap terpisah.
(() => {
    'use strict';
    const key = 'epresensi.panel.theme';
    const root = document.documentElement;
    const system = window.matchMedia('(prefers-color-scheme: dark)');
    const print = window.matchMedia('print');
    let preference;
    let button;

    function readPreference() {
        try {
            const stored = localStorage.getItem(key);
            preference = ['dark', 'light'].includes(stored) ? stored : null;
        } catch {
            // Jika penyimpanan diblokir, pertahankan pilihan selama halaman terbuka.
        }
    }

    function render(printing = print.matches) {
        const dark = !printing && (preference ? preference === 'dark' : system.matches);
        root.dataset.bsTheme = dark ? 'dark' : 'light';
        if (button) {
            button.setAttribute('aria-pressed', String(dark));
            button.title = dark ? 'Gunakan mode terang' : 'Gunakan mode gelap';
        }
    }

    readPreference();
    render();
    document.addEventListener('DOMContentLoaded', () => {
        button = document.querySelector('.tema-admin');
        if (!button) return;
        render();
        button.hidden = false;
        button.addEventListener('click', () => {
            preference = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            render();
            try { localStorage.setItem(key, preference); } catch { /* Mode privat */ }
        });
    });
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) {
            readPreference();
            render();
        }
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            readPreference();
            render();
        }
    });
    system.addEventListener('change', () => render());
    print.addEventListener('change', () => render());
    window.addEventListener('beforeprint', () => render(true));
    window.addEventListener('afterprint', () => render(false));
})();
