(() => {
    'use strict';
    const page = document.getElementById('histori-page');
    if (!page) return;
    const calendar = page.querySelector('#histori-calendar');
    const days = [...page.querySelectorAll('[data-day]')];
    const records = [...page.querySelectorAll('[data-record]')];
    const switches = [...page.querySelectorAll('[data-view]')];
    const filter = page.querySelector('#histori-filter');
    const more = page.querySelector('#histori-more');
    const empty = page.querySelector('#histori-empty');
    const count = page.querySelector('#histori-count');
    let mode = 'calendar';
    let selected = null;

    page.querySelector('.histori-switch').hidden = false;
    page.querySelector('.histori-filter').hidden = false;

    function render() {
        calendar.hidden = mode === 'list';
        switches.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.view === mode)));
        const matches = records.filter(record => filter.value === 'all' || record.dataset.status === filter.value);
        // Calendar mode previews recent rows. An explicitly selected date always remains visible.
        const preview = matches.filter(record => record.dataset.future !== '1').slice(0, 5);
        const visible = mode === 'list' || filter.value !== 'all' ? matches : preview;
        if (selected && matches.includes(selected) && !visible.includes(selected)) visible.push(selected);

        records.forEach(record => {
            record.hidden = !visible.includes(record);
            if (record.hidden) record.open = false;
        });
        days.forEach(day => {
            if (selected && day.dataset.day === selected.dataset.record) day.setAttribute('aria-current', 'date');
            else day.removeAttribute('aria-current');
        });
        empty.hidden = visible.length > 0;
        more.hidden = mode === 'list' || visible.length >= matches.length;
        count.textContent = `Menampilkan ${visible.length} dari ${matches.length} tanggal`;
    }

    switches.forEach(button => button.addEventListener('click', () => {
        mode = button.dataset.view;
        render();
    }));
    more.addEventListener('click', () => { mode = 'list'; render(); });
    filter.addEventListener('change', () => { selected = null; render(); });
    days.forEach(day => day.addEventListener('click', event => {
        event.preventDefault();
        const record = records.find(item => item.dataset.record === day.dataset.day);
        if (!record) return;
        selected = record;
        filter.value = 'all';
        records.forEach(item => { item.open = item === record; });
        render();
        const summary = record.querySelector('summary');
        summary.focus({preventScroll: true});
        record.scrollIntoView({block: 'start'});
    }));
    records.forEach(record => record.addEventListener('toggle', () => {
        if (record.open && !record.hidden) {
            selected = record;
            days.forEach(day => {
                if (day.dataset.day === record.dataset.record) day.setAttribute('aria-current', 'date');
                else day.removeAttribute('aria-current');
            });
        }
    }));

    render();
})();
