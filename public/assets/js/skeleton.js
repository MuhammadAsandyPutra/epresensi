(() => {
    'use strict';

    const script = document.currentScript;
    const fallback = script.dataset.fallbackPhoto;
    const privatePhoto = 'img[src*="/berkas/"]';

    function finishPhoto(image, failed) {
        if (failed && image.matches(privatePhoto) && !image.dataset.gagal && fallback) {
            image.dataset.gagal = '1';
            image.src = fallback;
        }
        image.dataset.skeletonDone = '1';
    }

    // Capture non-bubbling image events, including photos loaded before DOMContentLoaded.
    document.addEventListener('load', event => {
        if (event.target instanceof HTMLImageElement) {
            finishPhoto(event.target, false);
        }
    }, true);

    document.addEventListener('error', event => {
        if (event.target instanceof HTMLImageElement) {
            finishPhoto(event.target, true);
        }
    }, true);

    document.documentElement.classList.add('skeleton-enabled');

    function loading(element, active) {
        element.classList.toggle('skeleton-active', active);
        element.setAttribute('aria-busy', String(active));
    }

    window.PresensiSkeleton = {
        loading,
        pantauPeta(element, layer) {
            layer.on('loading', () => loading(element, true));
            // Leaflet emits load when all current tiles have loaded or failed.
            layer.on('load remove', () => loading(element, false));
            loading(element, layer.isLoading());
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll(privatePhoto).forEach(image => {
            if (image.complete) finishPhoto(image, image.naturalWidth === 0);
        });

        const page = document.querySelector('[data-skeleton-page]');
        if (!page) return;

        const placeholder = page.querySelector('.skeleton-navigation');
        const content = page.querySelector('.skeleton-page-content');
        let delay, recovery;

        function reset() {
            clearTimeout(delay);
            clearTimeout(recovery);
            placeholder.hidden = true;
            content.hidden = false;
            page.removeAttribute('aria-busy');
        }

        function start(event) {
            clearTimeout(delay);
            clearTimeout(recovery);
            delay = setTimeout(() => {
                if (event.defaultPrevented) return;
                content.hidden = true;
                placeholder.hidden = false;
                page.setAttribute('aria-busy', 'true');
                // Recover the current view if navigation is cancelled or stalls.
                recovery = setTimeout(reset, 30000);
            }, 150);
        }

        document.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const link = event.target.closest('#menu-samping a.nav-link, .appBottomMenu a.item, .pagination a[href]');
            if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
            const url = new URL(link.href, location.href);
            if (url.origin === location.origin && !url.hash && /^https?:$/.test(url.protocol)) start(event);
        });

        document.addEventListener('submit', event => {
            const form = event.target;
            const submitter = event.submitter;
            if (event.defaultPrevented || form.method !== 'get' || (form.target && form.target !== '_self')) return;
            // Export buttons use a different action; downloads keep the current page visible.
            if (submitter?.hasAttribute('formaction') || submitter?.hasAttribute('formtarget') || submitter?.hasAttribute('formmethod')) return;
            if (new URL(form.action, location.href).origin === location.origin) start(event);
        });

        window.addEventListener('pagehide', reset);
        window.addEventListener('pageshow', reset);
    });
})();
