(() => {
    'use strict';

    const body = document.body;
    const sidebar = document.getElementById('panel-side');
    const toggle = document.getElementById('panel-toggle');
    const workspace = document.querySelector('.panel-workspace');
    const mobile = window.matchMedia('(max-width: 991.98px)');
    const menus = document.querySelectorAll('.panel-pop');
    const search = document.querySelector('.panel-search');
    const input = search.querySelector('input');
    const results = search.querySelector('nav');
    const find = document.getElementById('panel-find');
    const active = sidebar.querySelector('[aria-current="page"]');

    function syncSidebar() {
        const open = mobile.matches && body.classList.contains('panel-open');
        const visible = mobile.matches ? open : !body.classList.contains('panel-hide');
        toggle.setAttribute('aria-expanded', String(visible));
        workspace.inert = open;
        sidebar.inert = !visible;
        if (visible && active) active.scrollIntoView({ block: 'nearest' });
        if (open) sidebar.querySelector('button').focus();
    }

    function closeSidebar() {
        body.classList.remove('panel-open');
        syncSidebar();
        toggle.focus();
    }

    toggle.addEventListener('click', () => {
        body.classList.toggle(mobile.matches ? 'panel-open' : 'panel-hide');
        syncSidebar();
    });
    document.querySelectorAll('[data-close-side]').forEach(el => el.addEventListener('click', closeSidebar));
    mobile.addEventListener('change', () => {
        body.classList.remove('panel-open', 'panel-hide');
        syncSidebar();
    });
    syncSidebar();

    function closeMenus(event) {
        menus.forEach(menu => {
            if (!menu.contains(event.target)) menu.open = false;
        });
    }
    document.addEventListener('click', closeMenus);
    document.addEventListener('focusin', closeMenus);

    // Only index links actually rendered for the signed-in role.
    const items = Array.from(sidebar.querySelectorAll('a.nav-link'), source => {
        const link = document.createElement('a');
        link.href = source.href;
        link.append(source.querySelector('i').cloneNode(), source.querySelector('span').textContent);
        results.append(link);
        const group = source.closest('section').querySelector('h2').textContent;
        return { link, text: [link.textContent, source.dataset.keywords, group].join(' ').toLowerCase() };
    });
    function filter() {
        const words = input.value.toLowerCase().trim().split(/\s+/);
        items.forEach(({link, text}) => { link.hidden = !words.every(word => text.includes(word)); });
        search.querySelector('p').hidden = !!results.querySelector('a:not([hidden])');
        results.scrollTop = 0;
    }
    function openSearch() {
        input.value = '';
        filter();
        search.showModal();
        input.focus();
    }
    if (/Mac|iPhone|iPad/.test(navigator.platform)) find.querySelector('kbd').textContent = '⌘ K';
    find.addEventListener('click', openSearch);
    input.addEventListener('input', filter);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) results.querySelector('a:not([hidden])')?.click();
    });
    search.addEventListener('click', event => {
        if (event.target === search || event.target.closest('a')) search.close();
    });
    search.addEventListener('keydown', event => {
        if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        const visible = Array.from(results.querySelectorAll('a:not([hidden])'));
        const index = visible.indexOf(document.activeElement);
        const next = index + (event.key === 'ArrowDown' ? 1 : -1);
        (visible[next] || input).focus();
    });
    document.addEventListener('keydown', event => {
        if (search.open || document.querySelector('.modal.show')) return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (workspace.inert) closeSidebar();
            openSearch();
        }
        if (event.key === 'Escape') {
            const pop = document.querySelector('.panel-pop[open]');
            if (pop) {
                pop.open = false;
                pop.querySelector('summary').focus();
            }
            if (workspace.inert) closeSidebar();
        }
        if (workspace.inert && event.key === 'Tab') {
            const links = sidebar.querySelectorAll('button, a');
            const first = links[0], last = links[links.length - 1];
            if (document.activeElement === (event.shiftKey ? first : last)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            }
        }
    });

    // Associate the existing inline filter labels without changing GET field names.
    document.querySelectorAll('form.card .form-label:not([for])').forEach((label, index) => {
        const field = label.nextElementSibling;
        if (!field?.matches('input:not([type=hidden]), select, textarea')) return;
        if (!field.id) field.id = 'panel-field-' + index;
        label.htmlFor = field.id;
    });
    // Long filter bars remain expanded without JS and on larger screens.
    document.querySelectorAll('form.card.card-body[method="get" i] > .row').forEach((row, index) => {
        const fields = row.querySelectorAll('input[name],select[name]');
        const submit = row.querySelector('button');
        if (submit && !submit.textContent.trim()) {
            submit.setAttribute('aria-label', 'Terapkan filter');
            const caption = document.createElement('span');
            caption.className = 'd-md-none ms-1';
            caption.textContent = 'Terapkan filter';
            submit.append(caption);
        }
        if (fields.length < 4) return;
        const count = Array.from(fields).filter(field => field.value !== '').length;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'panel-filter-toggle';
        if (!row.id) row.id = 'panel-filters-' + index;
        button.setAttribute('aria-controls', row.id);
        button.setAttribute('aria-expanded', String(!!row.closest('main')?.querySelector('.alert-danger')));
        button.innerHTML = '<i class="ti ti-adjustments-horizontal" aria-hidden="true"></i>' +
            (count ? 'Filter (' + count + ' aktif)' : 'Cari dan filter') +
            '<i class="ti ti-chevron-down" aria-hidden="true"></i>';
        button.addEventListener('click', () => {
            button.setAttribute('aria-expanded', String(button.getAttribute('aria-expanded') !== 'true'));
        });
        row.before(button);
    });
})();
