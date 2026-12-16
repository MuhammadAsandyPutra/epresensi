(() => {
    const hint = document.createElement('div');
    hint.className = 'tarik-refresh';
    hint.setAttribute('role', 'status');
    hint.hidden = true;
    document.body.append(hint);
    document.documentElement.classList.add('tarik-aktif');
    let start, ready = false, busy = false;
    const limit = 88;
    function reset() {
        start = null;
        ready = false;
        if (!busy) hint.hidden = true;
    }
    function blocked() {
        return window.scrollY > 0 || window.visualViewport?.scale > 1 ||
            document.querySelector('.modal.show,.swal2-container,.modal-open,[aria-modal="true"]') ||
            document.activeElement?.matches('input,textarea,select,[contenteditable]') ||
            Array.from(document.querySelectorAll('form input,form textarea,form select')).some(field => {
                if (field.type === 'hidden') return false;
                if (field.options) return Array.from(field.options).some(o => o.selected !== o.defaultSelected && (o.defaultSelected || o.index !== 0));
                if (['radio','checkbox'].includes(field.type)) return field.checked !== field.defaultChecked;
                return field.value !== field.defaultValue;
            });
    }
    document.addEventListener('touchstart', event => {
        reset();
        if (busy || event.touches.length !== 1 || blocked() ||
            event.target.closest('input,textarea,select,button,video,canvas,[contenteditable],.leaflet-container,.owl-carousel,.appBottomMenu')) return;
        for (let node = event.target; node && node !== document.body; node = node.parentElement) {
            if (node.scrollHeight > node.clientHeight && /auto|scroll/.test(getComputedStyle(node).overflowY)) return;
        }
        start = event.touches[0];
    }, {passive:true});
    document.addEventListener('touchmove', event => {
        if (!start) return;
        if (event.touches.length !== 1 || window.scrollY > 0) return reset();
        const dy = event.touches[0].clientY - start.clientY;
        const dx = Math.abs(event.touches[0].clientX - start.clientX);
        if (dy < 0 || dx > Math.max(6, dy)) return reset();
        if (event.cancelable) event.preventDefault();
        ready = dy >= limit;
        hint.hidden = dy < 10;
        hint.style.transform = 'translate(-50%,' + Math.min(48, dy / 2) + 'px)';
        const label = ready ? '↻  Lepaskan untuk memuat ulang' : '↓  Tarik untuk memuat ulang';
        if (hint.textContent !== label) hint.textContent = label;
    }, {passive:false});
    document.addEventListener('touchcancel', reset);
    document.addEventListener('touchend', event => {
        if (!ready || event.touches.length || blocked() || !navigator.onLine) return reset();
        busy = true;
        reset();
        hint.textContent = 'Memuat ulang…';
        window.location.reload();
    });
    window.addEventListener('pageshow', () => { busy = false; reset(); });
})();
