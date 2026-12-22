(() => {
    'use strict';

    // Abaikan area yang tertutup navigasi tetap, termasuk saat membuka tautan #pencapaian.
    const top = document.querySelector('.appHeader')?.offsetHeight || 0;
    const bottom = document.querySelector('.appBottomMenu')?.offsetHeight || 0;
    const targets = new Map();
    function update(element, ratio) {
        const task = targets.get(element);
        if (!task) return;
        const visible = !document.hidden && ratio > 0 && ratio >= task.minimum;
        if (task.visible === visible) return;
        task.visible = visible;
        if (!task.repeat) {
            observer?.unobserve(element);
            targets.delete(element);
        }
        task.run(visible);
    }

    const observer = typeof IntersectionObserver === 'function'
        ? new IntersectionObserver(entries => {
            for (const entry of entries) {
                update(entry.target, entry.isIntersecting ? entry.intersectionRatio : 0);
            }
        }, {rootMargin: '-' + top + 'px 0px -' + bottom + 'px 0px', threshold: [0, 0.001, 0.5]})
        : null;

    // Browser lama cukup mengukur elemen sekali per frame saat tampilan berubah.
    let queued = false;
    function check() {
        if (queued || document.hidden || !targets.size) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            const positions = Array.from(targets.keys(), element => {
                const r = element.getBoundingClientRect();
                const height = Math.min(r.bottom, innerHeight - bottom) - Math.max(r.top, top);
                const width = Math.min(r.right, innerWidth) - Math.max(r.left, 0);
                return [element, r.width && r.height && height > 0 && width > 0
                    ? height * width / (r.width * r.height) : 0];
            });
            for (const [element, ratio] of positions) update(element, ratio);
        });
    }
    if (!observer) {
        window.addEventListener('scroll', check, {passive: true});
        window.addEventListener('resize', check);
        document.addEventListener('toggle', check, true);
        window.addEventListener('load', check);
    }
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            for (const element of targets.keys()) update(element, 0);
        } else {
            check();
        }
    });

    function watch(element, run, {repeat = false, minimum = 0} = {}) {
        targets.set(element, {run, repeat, minimum, visible: false});
        if (observer) observer.observe(element);
        else check();
    }
    window.saatTerlihat = watch;

    for (const skeleton of document.querySelectorAll('.dashboard-feed-skeleton')) {
        watch(skeleton, visible => skeleton.classList.toggle('terlihat', visible), {repeat: true});
    }
    for (const icon of document.querySelectorAll('.histori-flame .api-streak')) {
        watch(icon, visible => icon.classList.toggle('menyala', visible), {repeat: true});
    }
    for (const element of document.querySelectorAll('[data-badge-baru], .rekap-cincin, .saldo-gerak')) {
        watch(element, () => element.classList.add('sudah-terlihat'), {minimum: 0.5});
    }
    for (const image of document.querySelectorAll('img[data-foto-presensi]')) {
        image.hidden = false;
        watch(image, () => { image.src = image.closest('a').href; });
    }
})();
