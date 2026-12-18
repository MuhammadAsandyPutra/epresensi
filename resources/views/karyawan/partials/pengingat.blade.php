<details style="margin:12px 0;padding:14px 16px;background:white;border:1px solid #d9e5e2;border-radius:16px;color:#16493f;font-size:14px">
    <summary style="cursor:pointer;font-weight:600">Notifikasi E-Presensi</summary>
    <p>Terima notifikasi 10 menit sebelum jam pulang dan 5 menit sesudahnya jika belum absen pulang. Anda juga akan menerima pemberitahuan saat Direksi menyetujui pengajuan dan pengingat mengaji setiap hari pukul 16.00 WITA. Aktifkan hanya di perangkat pribadi. Pengingat tetap aktif setelah keluar dari akun.</p>
    <button id="atur-push" type="button" disabled style="background:#096958;color:white;border:0;padding:10px 16px;border-radius:10px">Aktifkan pengingat</button>
    <span id="pesan-push" role="status"></span>
</details>
<script>
(async () => {
    const button = document.querySelector('#atur-push');
    const info = document.querySelector('#pesan-push');
    if (!window.isSecureContext || !('serviceWorker' in navigator) || !window.PushManager || !window.Notification) {
        info.textContent = 'Gunakan HTTPS dan browser yang mendukung notifikasi. Di iPhone, tambahkan ke Layar Utama lalu buka dari sana.';
        return;
    }
    async function save(sub, method = 'POST', cek = false) {
        const res = await fetch(@json(route('pengingat', [], false)), {
            method, headers: {'Content-Type':'application/json','Accept':'application/json',
                'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body: JSON.stringify({...sub.toJSON(), cek})
        });
        if (!res.ok || res.redirected) throw Error();
        if (cek) return (await res.json()).aktif;
    }
    let active = false;
    function render() {
        button.disabled = false;
        button.textContent = active ? 'Nonaktifkan pengingat' : 'Aktifkan pengingat';
        info.textContent = active ? 'Aktif di perangkat ini' : 'Nonaktif';
    }
    try {
        await navigator.serviceWorker.register(@json(asset('pengingat-sw.js')));
        const reg = await navigator.serviceWorker.ready;
        let sub = await reg.pushManager.getSubscription();
        active = sub && await save(sub, 'POST', true);
        render();
        button.onclick = async () => {
            button.disabled = true;
            try {
                if (active) {
                    await save(sub, 'DELETE');
                    active = false;
                    await sub.unsubscribe();
                    sub = null;
                } else {
                    if (await Notification.requestPermission() !== 'granted') throw Error();
                    const key = @json(config('pengingat.publicKey'));
                    const bytes = Uint8Array.from(atob(key.replace(/-/g,'+').replace(/_/g,'/')), c => c.charCodeAt(0));
                    sub = await reg.pushManager.subscribe({userVisibleOnly:true, applicationServerKey:bytes});
                    await save(sub);
                    active = true;
                }
                render();
            } catch {
                button.disabled = false;
                info.textContent = 'Periksa izin notifikasi dan koneksi, lalu muat ulang.';
            }
        };
    } catch {
        info.textContent = 'Pengingat belum tersedia. Muat ulang atau hubungi admin.';
    }
})();
</script>
