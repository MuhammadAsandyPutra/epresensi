(() => {
    'use strict';
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-reduced-motion: reduce)');
    const key = 'epresensi.kurangiGerak';
    let reduced = false;

    // Penyimpanan dapat ditolak oleh browser. Pengaturan sistem tetap berlaku.
    try { reduced = localStorage.getItem(key) === '1'; } catch {}
    function sync() {
        const off = media.matches || reduced;
        root.classList.toggle('kurangi-gerak', off);
        const control = document.querySelector('[data-opsi-gerak] input[data-gerak]');
        if (!control) return;
        control.disabled = media.matches;
        control.checked = off;
        document.getElementById('info-gerak').textContent = media.matches
            ? 'Gerakan dikurangi sesuai pengaturan perangkat.'
            : 'Berlaku untuk semua menu karyawan di browser ini.';
    }
    sync();
    media.addEventListener?.('change', sync);
    window.addEventListener('storage', event => {
        if (event.key === key) {
            reduced = event.newValue === '1';
            sync();
        }
    });
    document.addEventListener('DOMContentLoaded', () => {
        sync();
        const options = document.querySelector('[data-opsi-gerak]');
        if (!options) return;
        options.hidden = false;
        options.querySelector('input[data-gerak]').addEventListener('change', event => {
            reduced = event.target.checked;
            try { localStorage.setItem(key, reduced ? '1' : '0'); } catch {}
            sync();
        });
    });

    // Laravel tetap menentukan menu aktif. Simpan hanya posisi menu per tab, tanpa mencegat tautan.
    window.addEventListener('pageshow', () => {
        try { reduced = localStorage.getItem(key) === '1'; } catch {}
        sync();
        const links = [...document.querySelectorAll('.appBottomMenu .item')];
        const index = links.findIndex(item => item.getAttribute('aria-current') === 'page');
        if (index < 0) return;
        let previous;
        try {
            previous = sessionStorage.getItem('epresensi.menu');
            sessionStorage.setItem('epresensi.menu', String(index));
        } catch { return; }
        if (previous === null || !links[previous] || Number(previous) === index || root.classList.contains('kurangi-gerak')) return;
        const target = links[index].querySelector('.nav-ikon');
        if (!target) return;
        const dx = links[previous].getBoundingClientRect().left - links[index].getBoundingClientRect().left;
        target.style.setProperty('--jarak-menu', dx + 'px');
        target.classList.remove('geser-menu');
        void target.offsetWidth;
        target.classList.add('geser-menu');
    });
})();
