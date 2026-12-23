(() => {
    'use strict';
    const root = document.getElementById('dompet');
    const mask = root.querySelector('#uh-mask');
    const days = [...root.querySelectorAll('[data-jenis]')];
    const filters = [...root.querySelectorAll('[data-filter]')];
    const amounts = [...root.querySelectorAll('.uh-amount')].map(el => [el, el.textContent]);
    root.querySelector('#uh-month').addEventListener('change', e => e.target.form.submit());
    mask.addEventListener('click', () => {
        const hidden = mask.getAttribute('aria-pressed') !== 'true';
        mask.setAttribute('aria-pressed', String(hidden));
        mask.setAttribute('aria-label', hidden ? 'Tampilkan nominal' : 'Sembunyikan nominal');
        for (const [el, text] of amounts) el.textContent = hidden ? 'Rp •••••' : text;
    });
    filters.forEach(button => button.addEventListener('click', () => {
        filters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        const key = button.dataset.filter;
        let count = 0;
        days.forEach(item => {
            const type = item.dataset.jenis;
            item.hidden = key === 'nol' ? !['libur', 'kosong'].includes(type) : key !== 'semua' && key !== type;
            if (!item.hidden) count++;
        });
        root.querySelector('#uh-count').textContent = count + ' hari';
        root.querySelector('#uh-empty').hidden = count !== 0;
    }));
    if ('IntersectionObserver' in window) {
        const coin = root.querySelector('.coin');
        new IntersectionObserver(([entry]) => {
            coin.style.animationPlayState = entry.isIntersecting ? 'running' : 'paused';
        }).observe(root.querySelector('.uh-hero'));
    }
})();
