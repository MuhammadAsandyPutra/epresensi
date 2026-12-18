(() => {
    const root = document.getElementById('ep-push');
    if (!root) return;
    const el = id => root.querySelector('#ep-' + id);
    const dialog = root.querySelector('dialog');
    const bell = el('bell').getAttribute('d');
    const action = el('action');
    let reg, sub, state, busy = false;

    const modes = {
        off: ['Belum aktif', 'Dapatkan pengingat mengaji, absen pulang, dan kabar persetujuan Direksi.', 'Aktifkan notifikasi'],
        on: ['Di perangkat ini', '', 'Kelola'],
        denied: ['Izin browser diblokir', 'Izinkan notifikasi di browser untuk menerima pengingat.', 'Cara membuka izin'],
        unsupported: ['Belum didukung', 'Perangkat atau browser ini belum mendukung notifikasi.', 'Lihat panduan'],
        retry: ['Status belum diketahui', 'Periksa koneksi dan pastikan kamu masih masuk.', 'Coba lagi']
    };

    function render(mode) {
        state = mode;
        const active = mode === 'on';
        const [label, text, button] = modes[mode];
        el('title').textContent = active ? 'Notifikasi aktif' : 'Notifikasi saya';
        el('bell').setAttribute('d', active ? 'M4 12l5 5L20 6' : bell);
        el('state').textContent = label;
        el('summary').hidden = el('open').hidden = active;
        el('summary').textContent = text;
        el('open').textContent = button;
        el('manage').hidden = !active;
    }

    async function save(method, cek = false) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 15000);
        try {
            const res = await fetch(root.dataset.url, {
                method, signal: controller.signal,
                headers: {'Content-Type':'application/json', 'Accept':'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({...sub.toJSON(), cek})
            });
            if (!res.ok || res.redirected) throw Error();
            if (cek) return (await res.json()).aktif === true;
        } finally {
            clearTimeout(timer);
        }
    }

    async function check() {
        if (busy || dialog.open) return;
        if (!window.isSecureContext || !navigator.serviceWorker || !window.PushManager || !window.Notification) {
            return render('unsupported');
        }
        if (Notification.permission === 'denied') return render('denied');
        busy = true;
        el('manage').disabled = el('open').disabled = true;
        let timer;
        try {
            await navigator.serviceWorker.register(root.dataset.worker);
            reg = await Promise.race([navigator.serviceWorker.ready,
                new Promise((_, reject) => { timer = setTimeout(reject, 12000); })]);
            sub = await reg.pushManager.getSubscription();
            render(Notification.permission === 'granted' && sub && await save('POST', true) ? 'on' : 'off');
        } catch {
            render('retry');
        } finally {
            clearTimeout(timer);
            busy = el('manage').disabled = el('open').disabled = false;
        }
    }

    function show() {
        if (state === 'retry') return check();
        const guide = state === 'denied' || state === 'unsupported';
        el('list').hidden = guide;
        el('guide').hidden = !guide;
        el('error').hidden = true;
        el('heading').textContent = guide ? 'Izin notifikasi' : 'Notifikasi di perangkat ini';
        el('help').textContent = state === 'denied'
            ? 'Buka pengaturan situs di browser. Pilih Notifikasi, ubah ke Izinkan, lalu periksa kembali.'
            : 'Gunakan HTTPS dan browser yang mendukung Web Push. Coba buka situs di luar mode privat.';
        el('intro').textContent = state === 'on' ? 'Kamu menerima ketiga notifikasi berikut.' : 'Satu izin untuk tiga jenis notifikasi.';
        action.textContent = guide ? 'Periksa kembali' : state === 'on' ? 'Nonaktifkan notifikasi'
            : Notification.permission === 'granted' ? 'Aktifkan di perangkat ini' : 'Lanjut ke izin browser';
        if (!dialog.open) dialog.showModal();
    }

    el('open').onclick = el('manage').onclick = show;
    el('close').onclick = () => dialog.close();
    dialog.oncancel = e => { if (busy) e.preventDefault(); };
    action.onclick = async () => {
        if (busy) return;
        if (state === 'denied' || state === 'unsupported') {
            dialog.close();
            return check();
        }
        const label = action.textContent;
        busy = action.disabled = el('close').disabled = true;
        action.textContent = 'Memproses…';
        el('error').hidden = true;
        try {
            if (state === 'on') {
                await save('DELETE');
                await sub.unsubscribe().catch(() => false);
                sub = null;
                render('off');
            } else {
                const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
                if (permission === 'denied') {
                    render('denied');
                    show();
                    return;
                }
                if (permission !== 'granted') {
                    el('error').textContent = 'Izin belum diberikan. Pilih Izinkan saat browser meminta izin.';
                    el('error').hidden = false;
                    return;
                }
                const key = root.dataset.key.replace(/-/g,'+').replace(/_/g,'/');
                const bytes = Uint8Array.from(atob(key), c => c.charCodeAt(0));
                sub = await reg.pushManager.subscribe({userVisibleOnly:true, applicationServerKey:bytes});
                await save('POST');
                render('on');
            }
            dialog.close();
        } catch {
            el('error').textContent = 'Perubahan belum dapat dikonfirmasi. Periksa koneksi, lalu muat ulang halaman.';
            el('error').hidden = false;
        } finally {
            busy = action.disabled = el('close').disabled = false;
            if (action.textContent === 'Memproses…') action.textContent = label;
        }
    };
    window.addEventListener('pageshow', e => { if (e.persisted) check(); });
    check();
})();
