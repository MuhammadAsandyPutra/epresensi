(() => {
    'use strict';

    const dashboard = document.querySelector('[data-dashboard-url]');
    if (!dashboard) return;

    const text = value => typeof value === 'string' ? value.trim() : '';
    const dateFormat = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Makassar'
    });

    function formatDate(value) {
        const date = new Date(value);
        return value && !Number.isNaN(date.getTime()) ? dateFormat.format(date) : '';
    }

    function safeLink(value) {
        try {
            const url = new URL(value);
            return url.protocol === 'https:' && !url.username && !url.password ? url.href : null;
        } catch {
            return null;
        }
    }

    function renderVerse(section, data) {
        const arab = text(data?.arab);
        const terjemahan = text(data?.terjemahan);
        const surah = text(data?.surah);
        const nomor = Number(data?.nomor);
        const ayat = Number(data?.ayat);

        if (!arab || !terjemahan || !surah || !Number.isInteger(nomor) || nomor < 1 || !Number.isInteger(ayat) || ayat < 1) {
            throw new Error('Data ayat tidak lengkap.');
        }

        section.querySelector('[data-ayat-arab]').textContent = arab;
        section.querySelector('[data-ayat-translation]').textContent = terjemahan;
        section.querySelector('[data-ayat-reference]').textContent = 'QS. ' + surah + ' (' + nomor + ':' + ayat + ')';
    }

    function renderNews(list, articles) {
        if (!Array.isArray(articles)) throw new Error('Data berita tidak valid.');
        list.replaceChildren();

        for (const article of articles) {
            const url = safeLink(article?.url);
            const judul = text(article?.judul);
            if (!url || !judul) continue;

            const item = document.createElement('li');
            const link = document.createElement('a');
            link.className = 'dashboard-news-link';
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';

            const copy = document.createElement('span');
            copy.className = 'dashboard-news-copy';

            const title = document.createElement('span');
            title.className = 'dashboard-news-item-title';
            title.textContent = judul;

            const meta = document.createElement('span');
            meta.className = 'dashboard-news-meta';
            const date = formatDate(article.tanggal);
            meta.textContent = [text(article.sumber), date].filter(Boolean).join(' · ');
            copy.append(title, meta);

            const icon = document.createElement('ion-icon');
            icon.setAttribute('name', 'open-outline');
            icon.setAttribute('aria-hidden', 'true');

            link.append(copy, icon);
            item.append(link);
            list.append(item);
        }

        if (!list.childElementCount) throw new Error('Berita kosong.');
    }

    for (const section of dashboard.querySelectorAll('[data-dashboard-feed]')) {
        const type = section.dataset.dashboardFeed;
        const area = section.querySelector('[data-feed-area]');
        const skeleton = section.querySelector('[data-feed-skeleton]');
        const content = section.querySelector('[data-feed-content]');
        const error = section.querySelector('[data-feed-error]');
        const status = section.querySelector('[data-feed-status]');
        const buttons = section.querySelectorAll('[data-kategori]');
        let category = 'ekonomi';
        let currentRequest = null;

        async function load() {
            currentRequest?.abort();
            const request = new AbortController();
            currentRequest = request;
            const timeout = setTimeout(() => request.abort(), 22000);

            area.setAttribute('aria-busy', 'true');
            skeleton.hidden = false;
            content.hidden = true;
            error.hidden = true;
            status.textContent = 'Memuat ' + (type === 'ayat' ? 'ayat' : 'berita') + '…';

            try {
                const url = new URL(dashboard.dataset.dashboardUrl, window.location.href);
                url.searchParams.set('konten', type);
                if (type === 'berita') url.searchParams.set('kategori', category);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: request.signal
                });
                if (!response.ok) throw new Error('Konten tidak tersedia.');
                const result = await response.json();
                if (currentRequest !== request) return;

                if (type === 'ayat') renderVerse(section, result.data);
                else renderNews(content, result.data);

                content.hidden = false;
                status.textContent = result.stale ? 'Menampilkan data terakhir yang tersedia.' : '';
            } catch {
                if (currentRequest !== request) return;
                error.hidden = false;
                status.textContent = '';
            } finally {
                clearTimeout(timeout);
                if (currentRequest === request) {
                    currentRequest = null;
                    skeleton.hidden = true;
                    area.setAttribute('aria-busy', 'false');
                }
            }
        }

        section.querySelector('[data-feed-retry]').addEventListener('click', load);
        for (const button of buttons) {
            button.addEventListener('click', () => {
                const selected = button.dataset.kategori;
                if (selected === category) return;
                category = selected;
                for (const item of buttons) item.setAttribute('aria-pressed', String(item === button));
                load();
            });
        }
        load();
    }
})();
